<?php

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v2168\palette;

use pocketmine\block\BlockIds;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\NetworkNbtSerializer;
use pocketmine\network\bedrock\palette\BlockPalette as BaseBlockPalette;
use pocketmine\network\bedrock\palette\R12ToCurrentBlockMapEntry;
use function array_map;
use function count;
use function file_exists;
use function file_get_contents;
use function json_decode;

final class BlockPalette{

	private function __construct(){
		//NOOP
	}

	/** @var int[] */
	private static $runtimeToLegacyIdMap = [];
	/** @var int[] */
	private static $legacyToRuntimeIdMap = [];

	/** @var string */
	private static $encodedPalette;

	public static function init() : void{
		$nbt = new NetworkNbtSerializer();

		$nbtPath = \pocketmine\PATH . "src/pocketmine/resources/bedrock/v2168/canonical_block_states.nbt";
		if(!file_exists($nbtPath)){
			$nbtPath = \pocketmine\PATH . "src/pocketmine/resources/bedrock/canonical_block_states.nbt";
		}

		$mapPath = \pocketmine\PATH . "src/pocketmine/resources/bedrock/v2168/r12_to_current_block_map.bin";
		if(!file_exists($mapPath)){
			$mapPath = \pocketmine\PATH . "src/pocketmine/resources/bedrock/r12_to_current_block_map.bin";
		}

		$rawData = file_get_contents($nbtPath);

		$blockStates = array_map(function(TreeRoot $root) : CompoundTag{
			return $root->mustGetCompoundTag();
		}, $nbt->readMultiple($rawData));

		$legacyIdMap = json_decode(file_get_contents(\pocketmine\PATH . "src/pocketmine/resources/bedrock/block_id_map.json"), true);

		/** @var R12ToCurrentBlockMapEntry[] $legacyStateMap */
		$legacyStateMap = [];
		$legacyStateMapReader = new NetworkBinaryStream(file_get_contents($mapPath));

		while(!$legacyStateMapReader->feof()){
			$id = $legacyStateMapReader->getString();
			$meta = $legacyStateMapReader->getLShort();

			$state = $legacyStateMapReader->getNbtCompoundRoot();
			$legacyStateMap[] = new R12ToCurrentBlockMapEntry($id, $meta, $state);
		}

		/**
		 * @var int[][] $idToStatesMap string id -> int[] list of candidate state indices
		 */
		$idToStatesMap = [];
		foreach($blockStates as $runtimeId => $state){
			$idToStatesMap[$state->getString("name")][] = $runtimeId;
		}

		foreach($legacyStateMap as $pair){
			$id = $legacyIdMap[$pair->getId()] ?? null;
			if($id === null){
				continue;
			}
			$data = $pair->getMeta();

			$mappedState = $pair->getBlockState();
			$mappedName = $mappedState->getString("name");

			if(!isset($idToStatesMap[$mappedName])){
				continue;
			}

			foreach($idToStatesMap[$mappedName] as $k){
				$networkState = $blockStates[$k];
				if($mappedState->equals($networkState)){
					self::registerMapping($k, $id, $data);
					continue 2;
				}
			}
		}

		$stream = new NetworkBinaryStream();
		$stream->putUnsignedVarInt(count($blockStates));

		foreach($blockStates as $state){
			$stream->putString($state->getString("name"));
			$stream->put($nbt->write(new TreeRoot($state->getCompoundTag("states"))));
		}
		self::$encodedPalette = $stream->buffer;
	}

	private static function registerMapping(int $runtimeId, int $legacyId, int $legacyMeta) : void{
		self::$legacyToRuntimeIdMap[($legacyId << 5) | $legacyMeta] = $runtimeId;
		self::$runtimeToLegacyIdMap[$runtimeId] = ($legacyId << 5) | $legacyMeta;
	}

	public static function lazyInit() : void{
		if(self::$encodedPalette === null){
			self::init();
		}
	}

	public static function getRuntimeFromLegacyId(int $id, int $meta = 0) : int{
		if(self::$encodedPalette === null){
			self::init();
		}
		return self::$legacyToRuntimeIdMap[($id << 5) | $meta] ?? self::$legacyToRuntimeIdMap[$id << 5] ?? BaseBlockPalette::getRuntimeFromLegacyId($id, $meta);
	}

	public static function getLegacyFromRuntimeId(int $runtimeId, ?int &$id = 0, ?int &$meta = 0) : bool{
		if(self::$encodedPalette === null){
			self::init();
		}
		if(isset(self::$runtimeToLegacyIdMap[$runtimeId])){
			$v = self::$runtimeToLegacyIdMap[$runtimeId];
			$id = $v >> 5;
			$meta = $v & 0xf;
			return true;
		}
		return BaseBlockPalette::getLegacyFromRuntimeId($runtimeId, $id, $meta);
	}

	public static function getEncodedPalette() : string{
		self::lazyInit();
		return self::$encodedPalette;
	}
}
