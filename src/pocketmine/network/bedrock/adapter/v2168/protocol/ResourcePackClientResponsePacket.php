<?php

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v2168\protocol;

use pocketmine\network\bedrock\protocol\ResourcePackClientResponsePacket as BaseResourcePackClientResponsePacket;

class ResourcePackClientResponsePacket extends BaseResourcePackClientResponsePacket{
	public string $statusName = "";

	public function decodePayload(){
		$this->status = $this->getByte();
		$this->statusName = $this->getString();
		$this->packIds = [];
		if(!$this->feof()){
			$count = $this->getUnsignedVarInt();
			while($count-- > 0 && !$this->feof()){
				$this->packIds[] = $this->getString();
			}
		}
	}

	public function encodePayload(){
		$this->putByte($this->status);
		$this->putString($this->statusName);
		$this->putUnsignedVarInt(count($this->packIds));
		foreach($this->packIds as $id){
			$this->putString($id);
		}
	}
}
