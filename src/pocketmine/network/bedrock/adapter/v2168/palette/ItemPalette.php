<?php

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v2168\palette;

use InvalidArgumentException;
use InvalidStateException;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\bedrock\palette\ItemPalette as BaseItemPalette;
use UnexpectedValueException;
use function count;
use function file_exists;
use function file_get_contents;
use function json_decode;

final class ItemPalette{

	private function __construct(){
		//NOOP
	}

	/** @var int[] */
	private static $stringToRuntimeIdMap = [];
	/** @var string[] */
	private static $runtimeToStringIdMap = [];

	/** @var int[] */
	private static $simpleLegacyToRuntimeIdMap = [];
	/** @var int[] */
	private static $simpleRuntimeToLegacyIdMap = [];

	/** @var int[][] */
	private static $complexLegacyToRuntimeIdMap = []; // array[internalID][metadata] = runtimeID
	/** @var int[][] */
	private static $complexRuntimeToLegacyIdMap = []; // array[runtimeID] = [internalID, metadata]

	/** @var string */
	private static $encodedPalette;

	public static function init() : void{
		$itemMapPath = \pocketmine\PATH . "src/pocketmine/resources/bedrock/v2168/r16_to_current_item_map.json";
		if(!file_exists($itemMapPath)){
			$itemMapPath = \pocketmine\PATH . "src/pocketmine/resources/bedrock/r16_to_current_item_map.json";
		}

		$itemListPath = \pocketmine\PATH . "src/pocketmine/resources/bedrock/v2168/required_item_list.json";
		if(!file_exists($itemListPath)){
			$itemListPath = \pocketmine\PATH . "src/pocketmine/resources/bedrock/required_item_list.json";
		}

		/** @var int[] $itemPalette */
		$itemMap = json_decode(file_get_contents($itemMapPath), true);

		/** @var int[] $itemPalette */
		$stringToIntMap = json_decode(file_get_contents(\pocketmine\PATH . "src/pocketmine/resources/bedrock/item_id_map.json"), true);

		$simpleMappings = [];
		if(isset($itemMap["simple"])){
			foreach($itemMap["simple"] as $oldId => $newId){
				if(!isset($stringToIntMap[$oldId])){
					continue;
				}
				$simpleMappings[$newId] = $stringToIntMap[$oldId];
			}
		}
		foreach($stringToIntMap as $stringId => $intId){
			if(!isset($simpleMappings[$stringId])){
				$simpleMappings[$stringId] = $intId;
			}
		}

		$complexMappings = [];
		if(isset($itemMap["complex"])){
			foreach($itemMap["complex"] as $oldId => $map){
				foreach($map as $meta => $newId){
					if(isset($stringToIntMap[$oldId])){
						$complexMappings[$newId] = [$stringToIntMap[$oldId], (int) $meta];
					}
				}
			}
		}

		$itemList = json_decode(file_get_contents($itemListPath), true);
		foreach($itemList as $stringId => $entry){
			$runtimeId = $entry["runtime_id"];

			self::$stringToRuntimeIdMap[$stringId] = $runtimeId;
			self::$runtimeToStringIdMap[$runtimeId] = $stringId;

			if(isset($complexMappings[$stringId])){
				[$id, $meta] = $complexMappings[$stringId];
				self::$complexLegacyToRuntimeIdMap[$id][$meta] = $runtimeId;
				self::$complexRuntimeToLegacyIdMap[$runtimeId] = [$id, $meta];
			}elseif(isset($simpleMappings[$stringId])){
				self::$simpleLegacyToRuntimeIdMap[$simpleMappings[$stringId]] = $runtimeId;
				self::$simpleRuntimeToLegacyIdMap[$runtimeId] = $simpleMappings[$stringId];
			}
		}

		$stream = new NetworkBinaryStream();
		$stream->putUnsignedVarInt(count($itemList));
		foreach($itemList as $stringId => $entry){
			$stream->putString($stringId);
			$stream->putLShort($entry["runtime_id"]);
			$stream->putBool($entry["component_based"]);
		}
		self::$encodedPalette = $stream->buffer;
	}

	public static function lazyInit() : void{
		if(self::$encodedPalette === null){
			self::init();
		}
	}

	public static function getStringFromRuntimeId(int $runtimeId) : string{
		self::lazyInit();
		return self::$runtimeToStringIdMap[$runtimeId] ?? "minecraft:unknown";
	}

	public static function getRuntimeFromStringId(string $stringId) : int{
		self::lazyInit();
		return self::$stringToRuntimeIdMap[$stringId] ?? 0;
	}

	public static function getRuntimeFromLegacyId(int $id, int $meta = 0) : int{
		self::lazyInit();
		if(isset(self::$complexLegacyToRuntimeIdMap[$id][$meta])){
			return self::$complexLegacyToRuntimeIdMap[$id][$meta];
		}
		return self::$simpleLegacyToRuntimeIdMap[$id] ?? 0;
	}

	public static function getLegacyFromRuntimeId(int $runtimeId, ?int &$id = 0, ?int &$meta = 0) : bool{
		self::lazyInit();
		if(isset(self::$complexRuntimeToLegacyIdMap[$runtimeId])){
			[$id, $meta] = self::$complexRuntimeToLegacyIdMap[$runtimeId];
			return true;
		}
		if(isset(self::$simpleRuntimeToLegacyIdMap[$runtimeId])){
			$id = self::$simpleRuntimeToLegacyIdMap[$runtimeId];
			$meta = 0;
			return true;
		}
		return false;
	}

	public static function getEncodedPalette() : string{
		self::lazyInit();
		return self::$encodedPalette;
	}
}
