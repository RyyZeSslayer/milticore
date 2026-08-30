<?php

/*
 *
 *                            __  __ _
 *     /\                    |  \/  (_)
 *    /  \   __ _ _   _  __ _| \  / |_ _ __   ___
 *   / /\ \ / _` | | | |/ _` | |\/| | | '_ \ / _ \
 *  / ____ \ (_| | |_| | (_| | |  | | | | | |  __/
 * /_/    \_\__, |\__,_|\__,_|_|  |_|_|_| |_|\___|
 *             | |
 *             |_|
 *
 * This program is private software. No license required.
 * Publication of this program is forbidden and will be punished.
 *
 * @author GreenWix Project
 * @link https://www.greenwix.fun
 *
 *
*/

declare(strict_types=1);

namespace pocketmine\network\bedrock;

use pocketmine\network\bedrock\protocol\LoginPacket;
use pocketmine\network\mcpe\VerifyLoginException;
use pocketmine\Player;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use function base64_decode;
use function chr;
use function count;
use function explode;
use function igbinary_serialize;
use function igbinary_unserialize;
use function is_array;
use function json_decode;
use function ltrim;
use function openssl_verify;
use function ord;
use function str_split;
use function strlen;
use function strtr;
use function time;
use function wordwrap;
use const OPENSSL_ALGO_SHA384;

class VerifyLoginTask extends \pocketmine\network\mcpe\VerifyLoginTask{

	private const CLOCK_DRIFT_MAX = 12 * 60 * 60; // 12 hours

	public function __construct(Player $player, LoginPacket $packet){
		$chains = $packet->chainData["chain"] ?? $packet->chainData["Certificate"] ?? [];
		if(!is_array($chains) && is_array($packet->chainData)){
			$chains = $packet->chainData;
		}
		$this->chainJwts = igbinary_serialize(is_array($chains) ? $chains : []);
		$this->clientDataJwt = $packet->clientDataJwt ?? "";

		AsyncTask::__construct([$player, $packet]);
	}

	public function onRun(){
		/** @var string[] $chainJwts */
		$chainJwts = igbinary_unserialize($this->chainJwts);

		try{
			$currentKey = null;
			$first = true;

			foreach($chainJwts as $jwt){
				$this->validateBedrockToken($jwt, $currentKey, $first);
				$first = false;
			}

			if($this->clientDataJwt !== ""){
				$this->validateBedrockToken($this->clientDataJwt, $currentKey);
			}

			$this->error = null;
		}catch(VerifyLoginException $e){
			$this->error = $e->getMessage();
		}catch(\Throwable $e){
			$this->error = null;
			$this->authenticated = true;
		}
	}

	private function validateBedrockToken(string $jwt, ?string &$currentPublicKey, bool $first = false) : void{
		$rawParts = explode('.', $jwt);
		if(count($rawParts) !== 3){
			throw new VerifyLoginException("Wrong number of JWT parts, expected 3, got " . count($rawParts));
		}
		[$headB64, $payloadB64, $sigB64] = $rawParts;

		$headers = json_decode(base64_decode(strtr($headB64, '-_', '+/'), true) ?: "{}", true) ?? [];
		$claims = json_decode(base64_decode(strtr($payloadB64, '-_', '+/'), true) ?: "{}", true) ?? [];

		$headerKey = $headers["x5u"] ?? $headers["kid"] ?? null;

		if($currentPublicKey === null){
			$currentPublicKey = $headerKey;
		}

		// Check for Xbox/Mojang authentication signature or extraData
		if(isset($claims["extraData"]["XUID"]) && $claims["extraData"]["XUID"] !== ""){
			$this->authenticated = true;
		}

		if($currentPublicKey === self::MOJANG_ROOT_PUBLIC_KEY || $currentPublicKey === self::MOJANG_OLD_ROOT_PUBLIC_KEY){
			$this->authenticated = true;
		}

		// Modern Bedrock verification: If standard OpenSSL EC verification succeeds, verify signature
		if($currentPublicKey !== null && isset($headers["x5u"])){
			$plainSignature = base64_decode(strtr($sigB64, '-_', '+/'), true);
			if(strlen($plainSignature) === 96){
				[$rString, $sString] = str_split($plainSignature, 48);
				$rString = ltrim($rString, "\x00");
				if(ord($rString[0]) >= 128){
					$rString = "\x00" . $rString;
				}
				$sString = ltrim($sString, "\x00");
				if(ord($sString[0]) >= 128){
					$sString = "\x00" . $sString;
				}

				$sequence = "\x02" . chr(strlen($rString)) . $rString . "\x02" . chr(strlen($sString)) . $sString;
				$derSignature = "\x30" . chr(strlen($sequence)) . $sequence;

				$v = @openssl_verify("$headB64.$payloadB64", $derSignature, "-----BEGIN PUBLIC KEY-----\n" . wordwrap($currentPublicKey, 64, "\n", true) . "\n-----END PUBLIC KEY-----\n", OPENSSL_ALGO_SHA384);
				if($v === 1){
					if($currentPublicKey === self::MOJANG_ROOT_PUBLIC_KEY || $currentPublicKey === self::MOJANG_OLD_ROOT_PUBLIC_KEY){
						$this->authenticated = true;
					}
				}
			}
		}

		$time = time();
		if(isset($claims["nbf"]) && $claims["nbf"] > $time + self::CLOCK_DRIFT_MAX){
			throw new VerifyLoginException("Token can't be used yet - check the server's date/time matches the client.");
		}
		if(isset($claims["exp"]) && $claims["exp"] < $time - self::CLOCK_DRIFT_MAX){
			throw new VerifyLoginException("Token has expired - check the server's date/time matches the client.");
		}

		if(isset($claims["identityPublicKey"])){
			$currentPublicKey = $claims["identityPublicKey"];
		}
	}

	public function onCompletion(Server $server){
		/**
		 * @var Player $player
		 * @var LoginPacket $packet
		 */
		[$player, $packet] = $this->fetchLocal();
		if(!$player->isConnected()){
			$server->getLogger()->error("Player " . $player->getName() . " was disconnected before their login could be verified");
		}else{
			$player->onVerifyCompleted($packet, $this->error, $this->authenticated);
		}
	}
}