<?php

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v2168;

use Closure;
use pocketmine\network\bedrock\adapter\ProtocolAdapter;
use pocketmine\network\bedrock\adapter\v2168\palette\BlockPalette as BlockPalette2168;
use pocketmine\network\bedrock\adapter\v2168\palette\ItemPalette as ItemPalette2168;
use pocketmine\network\bedrock\adapter\v2168\protocol as v2168;
use pocketmine\network\bedrock\palette\BlockPalette;
use pocketmine\network\bedrock\protocol\DataPacket;
use pocketmine\network\bedrock\protocol\LevelEventPacket;
use pocketmine\network\bedrock\protocol\LevelSoundEventPacket;
use pocketmine\network\bedrock\protocol\PacketPool;
use pocketmine\network\bedrock\protocol\UpdateBlockPacket;
use pocketmine\network\mcpe\RakLibInterface;
use pocketmine\utils\Binary;
use function property_exists;

class Protocol2168Adapter implements ProtocolAdapter{
	public const PROTOCOL_VERSION = 2168;

	protected const PACKET_MAP = [
		v2168\ProtocolInfo::LOGIN_PACKET => v2168\LoginPacket::class,
		v2168\ProtocolInfo::RESOURCE_PACKS_INFO_PACKET => v2168\ResourcePacksInfoPacket::class,
		v2168\ProtocolInfo::RESOURCE_PACK_CLIENT_RESPONSE_PACKET => v2168\ResourcePackClientResponsePacket::class,
		v2168\ProtocolInfo::RESOURCE_PACK_STACK_PACKET => v2168\ResourcePackStackPacket::class,
		v2168\ProtocolInfo::START_GAME_PACKET => v2168\StartGamePacket::class,
	];

	public function __construct(){
		BlockPalette2168::lazyInit();
		ItemPalette2168::lazyInit();
	}

	public function processClientToServer(string $buf) : ?DataPacket{
		$offset = 0;
		$pid = Binary::readUnsignedVarInt($buf, $offset);

		if(isset(self::PACKET_MAP[$pid])){
			$class = self::PACKET_MAP[$pid];

			return new $class($buf);
		}

		$packet = PacketPool::getPacket($buf);
		$this->processBlocks($packet, true);
		return $packet;
	}

	public function processServerToClient(DataPacket $packet) : ?DataPacket{
		$pid = $packet->pid();
		if(isset(self::PACKET_MAP[$pid])){
			$class = self::PACKET_MAP[$pid];

			$pk = new $class();
			foreach($packet as $k => $v){
				if($k === "isEncoded" or $k === "wasDecoded" or $k === "buffer" or $k === "offset"){
					continue;
				}

				if(property_exists($pk, $k)){
					$pk->{$k} = $v;
				}
			}

			return $pk;
		}

		$packet = clone $packet;
		$this->processBlocks($packet, false);

		$packet->isEncoded = false;
		return $packet;
	}

	public function translateBlockId(int $runtimeId) : int{
		BlockPalette::getLegacyFromRuntimeId($runtimeId, $id, $meta);
		return BlockPalette2168::getRuntimeFromLegacyId($id, $meta);
	}

	protected function processBlocks(DataPacket $packet, bool $clientToServer) : void{
		if($clientToServer){
			$c = function(int $runtimeId) : int{
				BlockPalette2168::getLegacyFromRuntimeId($runtimeId, $id, $meta);
				return BlockPalette::getRuntimeFromLegacyId($id, $meta);
			};

			if(!$packet->wasDecoded){
				$packet->decode();
			}
		}else{
			$c = Closure::fromCallable([$this, 'translateBlockId']);
		}

		if($packet instanceof LevelSoundEventPacket){
			if($packet->sound === LevelSoundEventPacket::SOUND_HIT or $packet->sound === LevelSoundEventPacket::SOUND_PLACE){
				$packet->extraData = $c($packet->extraData);
			}
		}elseif($packet instanceof UpdateBlockPacket){
			$packet->blockRuntimeId = $c($packet->blockRuntimeId);
		}elseif($packet instanceof LevelEventPacket){
			if($packet->evid === LevelEventPacket::EVENT_PARTICLE_PUNCH_BLOCK){
				$face = $packet->data >> 24;
				$packet->data = $c($packet->data & 0xffffff) | ($face << 24);
			}elseif($packet->evid === LevelEventPacket::EVENT_PARTICLE_DESTROY){
				$packet->data = $c($packet->data);
			}
		}
	}

	public function getChunkProtocol() : int{
		return self::PROTOCOL_VERSION;
	}

	public function getProtocolVersion() : int{
		return self::PROTOCOL_VERSION;
	}

	public function getRakNetProtocolVersion() : int{
		return RakLibInterface::BEDROCK_RAKNET_PROTOCOL_VERSION;
	}
}
