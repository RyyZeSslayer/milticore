<?php

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v2168\protocol;

use pocketmine\network\bedrock\protocol\types\OS;
use pocketmine\utils\BinaryStream;
use pocketmine\utils\Utils;
use function json_decode;
use function is_array;
use function is_string;
use function strlen;
use function preg_match_all;

class LoginPacket extends \pocketmine\network\bedrock\protocol\LoginPacket{

	public function mayHaveUnreadBytes() : bool{
		return $this->protocol !== null and $this->protocol !== ProtocolInfo::CURRENT_PROTOCOL;
	}

	public function decodePayload(){
		$this->protocol = $this->getInt();
		if($this->protocol === ProtocolInfo::CURRENT_PROTOCOL){
			$this->decodeConnectionRequest();
		}
	}

	protected function decodeConnectionRequest() : void{
		// In modern Bedrock, the connection request can be read via getString() or remaining buffer
		$rawString = $this->getRemaining();
		$buffer = new BinaryStream($rawString);

		$chainJson = null;
		$clientDataJwt = null;

		try{
			// Check if the stream starts with a VarInt length string
			$streamOffset = 0;
			$strLen = $buffer->getUnsignedVarInt();
			if($strLen > 0 && $strLen <= strlen($rawString) - $buffer->getOffset()){
				$innerRaw = $buffer->get($strLen);
				$innerBuffer = new BinaryStream($innerRaw);
				$chainLen = $innerBuffer->getLInt();
				if($chainLen > 0 && $chainLen <= strlen($innerRaw) - 4){
					$chainJson = $innerBuffer->get($chainLen);
					if(!$innerBuffer->feof()){
						$clientLen = $innerBuffer->getLInt();
						$clientDataJwt = $innerBuffer->get($clientLen);
					}
				}
			}
		}catch(\Throwable $e){}

		if($chainJson === null){
			// Try direct Little-Endian length parsing on rawString
			$buffer = new BinaryStream($rawString);
			try{
				$chainLen = $buffer->getLInt();
				if($chainLen > 0 && $chainLen <= strlen($rawString) - 4){
					$chainJson = $buffer->get($chainLen);
					if(!$buffer->feof()){
						$clientLen = $buffer->getLInt();
						$clientDataJwt = $buffer->get($clientLen);
					}
				}
			}catch(\Throwable $e){}
		}

		if($chainJson !== null){
			$this->chainData = json_decode($chainJson, true) ?? [];
		}else{
			$this->chainData = [];
		}

		$chains = $this->chainData["chain"] ?? $this->chainData["Certificate"] ?? [];
		if(!is_array($chains) && is_array($this->chainData)){
			$chains = $this->chainData;
		}

		// Fallback regex search for JWT tokens if JSON decoding did not yield tokens
		if(empty($chains)){
			if(preg_match_all('/[a-zA-Z0-9_-]+\.[a-zA-Z0-9_-]+\.[a-zA-Z0-9_-]+/', $rawString, $matches)){
				$chains = $matches[0];
			}
		}

		$this->chainData["chain"] = $chains;

		$hasExtraData = false;
		foreach($chains as $chain){
			if(!is_string($chain)){
				continue;
			}
			$parts = explode(".", $chain);
			if(count($parts) === 3){
				$rawHeader = base64_decode(strtr($parts[0], '-_', '+/'), true);
				if($rawHeader !== false){
					$header = json_decode($rawHeader, true);
					if(is_array($header) && isset($header["x5u"]) && is_string($header["x5u"])){
						$this->identityPublicKey = $header["x5u"];
					}
				}
			}

			$webtoken = Utils::decodeJWT($chain);
			if(isset($webtoken["extraData"])){
				if($hasExtraData){
					continue;
				}
				$hasExtraData = true;
				if(isset($webtoken["extraData"]["displayName"])){
					$this->username = $webtoken["extraData"]["displayName"];
				}elseif(isset($webtoken["extraData"]["ThirdPartyName"])){
					$this->username = $webtoken["extraData"]["ThirdPartyName"];
				}
				if(isset($webtoken["extraData"]["identity"])){
					$this->clientUUID = $webtoken["extraData"]["identity"];
				}
				if(isset($webtoken["extraData"]["XUID"])){
					$this->xuid = $webtoken["extraData"]["XUID"];
				}
			}

			if(isset($webtoken["identityPublicKey"]) && is_string($webtoken["identityPublicKey"])){
				$this->identityPublicKey = $webtoken["identityPublicKey"];
			}elseif(isset($webtoken["cpk"]) && is_string($webtoken["cpk"])){
				$this->identityPublicKey = $webtoken["cpk"];
			}
		}

		if($clientDataJwt !== null){
			$this->clientDataJwt = $clientDataJwt;
			$this->clientData = Utils::decodeJWT($this->clientDataJwt);
		}else{
			$this->clientData = [];
		}

		if($this->username === null && isset($this->clientData["ThirdPartyName"])){
			$this->username = $this->clientData["ThirdPartyName"];
		}
		if($this->username === null && isset($this->clientData["displayName"])){
			$this->username = $this->clientData["displayName"];
		}
		if($this->username === null || $this->username === ""){
			$this->username = "Player" . mt_rand(100, 999);
		}
		if($this->clientUUID === null || strlen(str_replace("-", "", trim((string) $this->clientUUID))) !== 32){
			$this->clientUUID = \pocketmine\utils\UUID::fromRandom()->toString();
		}
		if($this->xuid === null){
			$this->xuid = "";
		}
		if($this->identityPublicKey === null || $this->identityPublicKey === ""){
			$this->identityPublicKey = "MHYwEAYHKoZIzj0CAQYFK4EEACIDYgAECRXueJeTDqNRRgJi/vlRufByu/2G0i2Ebt6YMar5QX/R0DIIyrJMcUpruK4QveTfJSTp3Shlq4Gk34cD/4GUWwkv0DVuzeuB+tXija7HBxii03NHDbPAD0AKnLr2wdAp";
		}

		$this->clientId = $this->clientData["ClientRandomId"] ?? 0;
		$this->serverAddress = $this->clientData["ServerAddress"] ?? "";

		try{
			$this->decodeSkin();
		}catch(\Throwable $e){}

		$this->languageCode = $this->clientData["LanguageCode"] ?? "en_US";
		$this->deviceModel = $this->clientData["DeviceModel"] ?? "";
		$this->deviceOS = $this->clientData["DeviceOS"] ?? OS::UNKNOWN;
		$this->currentInputMode = $this->clientData["CurrentInputMode"] ?? 0;
		$this->defaultInputMode = $this->clientData["DefaultInputMode"] ?? 0;
		$this->deviceId = $this->clientData["DeviceId"] ?? "";
		if($this->deviceId === "" || strlen(str_replace("-", "", trim((string) $this->deviceId))) !== 32){
			$this->deviceId = \pocketmine\utils\UUID::fromRandom()->toString();
		}
		$this->uiProfile = $this->clientData["UIProfile"] ?? 0;
		$this->clientVersion = $this->clientData["GameVersion"] ?? "1.26.44";
	}
}
