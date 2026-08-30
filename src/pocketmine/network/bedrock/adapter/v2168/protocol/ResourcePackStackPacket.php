<?php

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v2168\protocol;

use pocketmine\network\bedrock\protocol\ResourcePackStackPacket as BaseResourcePackStackPacket;
use function count;

class ResourcePackStackPacket extends BaseResourcePackStackPacket{

	public function encodePayload(){
		$this->putBool($this->mustAccept);

		$this->putUnsignedVarInt(count($this->resourcePackStack));
		foreach($this->resourcePackStack as $entry){
			$this->putString($entry->getPackId());
			$this->putString($entry->getPackVersion());
			$this->putString(""); // subpack name
		}

		$this->putString(ProtocolInfo::MINECRAFT_VERSION_NETWORK);
		$this->putExperiments($this->experiments);
		$this->putBool(false); // hasEditorPacks
	}
}
