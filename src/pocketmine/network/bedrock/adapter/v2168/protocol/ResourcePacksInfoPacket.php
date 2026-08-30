<?php

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v2168\protocol;

use pocketmine\network\bedrock\protocol\ResourcePacksInfoPacket as BaseResourcePacksInfoPacket;
use pocketmine\utils\UUID;
use function count;

class ResourcePacksInfoPacket extends BaseResourcePacksInfoPacket{

	public function encodePayload(){
		$this->putBool($this->mustAccept);
		$this->putBool(false); // hasAddons
		$this->putBool(false); // hasScripts
		$this->putBool(true); // forceDisableVibrantVisuals (1.26+ matching PMMP 5.46.0)
		$this->putUUID(new UUID()); // worldTemplateId (16 bytes)
		$this->putString(""); // worldTemplateVersion

		$this->putUnsignedVarInt(count($this->resourcePackEntries));
		foreach($this->resourcePackEntries as $entry){
			$this->putUUID(UUID::fromString($entry->getPackId()));
			$this->putString($entry->getPackVersion());
			$this->putLLong($entry->getPackSize());
			$this->putString(""); // encryption key
			$this->putString(""); // subpack name
			$this->putString(""); // content identity
			$this->putBool(false); // has scripts
			$this->putBool(false); // is addon pack
			$this->putBool(false); // is raytracing capable
			$this->putString(""); // cdn url
		}
	}
}
