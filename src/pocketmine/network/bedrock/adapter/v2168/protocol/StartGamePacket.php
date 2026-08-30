<?php

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v2168\protocol;

use pocketmine\nbt\TreeRoot;
use pocketmine\network\bedrock\palette\ItemPalette;
use pocketmine\network\bedrock\protocol\EducationUriResource;
use pocketmine\network\bedrock\protocol\StartGamePacket as BaseStartGamePacket;
use pocketmine\network\mcpe\NetworkNbtSerializer;

class StartGamePacket extends BaseStartGamePacket{

	public function encodePayload(){
		$this->putActorUniqueId($this->actorUniqueId);
		$this->putActorRuntimeId($this->actorRuntimeId);
		$this->putVarInt($this->playerGamemode);

		$this->putVector3($this->playerPosition);

		$this->putLFloat($this->pitch);
		$this->putLFloat($this->yaw);

		//Level settings
		$this->putLLong($this->seed);
		$this->putLShort($this->spawnBiomeType);
		$this->putString($this->userDefinedBiomeName);
		$this->putVarInt($this->dimension);
		$this->putVarInt($this->generator);
		$this->putVarInt($this->worldGamemode);
		$this->putVarInt($this->difficulty);
		$this->putBlockPosition($this->spawnX, $this->spawnY, $this->spawnZ);
		$this->putBool($this->hasAchievementsDisabled);
		$this->putBool($this->isEditorMode);
		$this->putBool($this->createdInEditorMode);
		$this->putBool($this->exportedFromEditorMode);
		$this->putVarInt($this->time);
		$this->putVarInt($this->eduEditionOffer);
		$this->putBool($this->hasEduFeaturesEnabled);
		$this->putString($this->educationProductId);
		$this->putLFloat($this->rainLevel);
		$this->putLFloat($this->lightningLevel);
		$this->putBool($this->hasConfirmedPlatformLockedContent);
		$this->putBool($this->isMultiplayerGame);
		$this->putBool($this->hasLANBroadcast);
		$this->putVarInt($this->xboxLiveBroadcastIntent);
		$this->putVarInt($this->platformBroadcastIntent);
		$this->putBool($this->commandsEnabled);
		$this->putBool($this->isTexturePacksRequired);
		$this->putGameRules($this->gameRules);
		$this->putExperiments($this->experiments);
		$this->putBool($this->hasBonusChestEnabled);
		$this->putBool($this->hasStartWithMapEnabled);
		$this->putVarInt($this->defaultPlayerPermission);
		$this->putLInt($this->serverChunkTickRadius);
		$this->putBool($this->hasLockedBehaviorPack);
		$this->putBool($this->hasLockedResourcePack);
		$this->putBool($this->isFromLockedWorldTemplate);
		$this->putBool($this->useMsaGamertagsOnly);
		$this->putBool($this->isFromWorldTemplate);
		$this->putBool($this->isWorldTemplateOptionLocked);
		$this->putBool($this->onlySpawnV1Villagers);
		$this->putBool($this->disablePersona);
		$this->putBool($this->disableCustomSkins);
		$this->putBool($this->muteEmoteAnnouncements);
		$this->putString(ProtocolInfo::MINECRAFT_VERSION_NETWORK);
		$this->putLInt($this->limitedWorldWidth);
		$this->putLInt($this->limitedWorldDepth);
		$this->putBool($this->newNether);
		($this->eduSharedUriResource ?? new EducationUriResource("", ""))->write($this);

		$this->putBool($this->isExperimentalGameplayForced);
		if($this->isExperimentalGameplayForced){
			$this->putBool($this->forceExperimentalGameplay);
		}
		$this->putByte($this->chatRestrictionLevel);
		$this->putBool($this->disablePlayerInteractions);

		$this->putString($this->levelId);
		$this->worldName = "Bedwars";
		$this->putString($this->worldName);
		$this->putString($this->premiumWorldTemplateId);
		$this->putBool($this->isTrial);
		$this->playerMovementSettings->write($this);
		$this->putLLong($this->currentTick);

		$this->putVarInt($this->enchantmentSeed);

		$this->putUnsignedVarInt(0); // Custom block count
		$this->put(ItemPalette::getEncodedPalette());

		$this->putString($this->multiplayerCorrelationId);
		$this->putBool($this->isInventoryServerAuthoritative);
		$this->putString($this->serverSoftwareVersion);

		$nbt = new NetworkNbtSerializer();
		$this->put($nbt->write(new TreeRoot($this->playerActorProperties)));

		$this->putLLong(0); // block palette checksum

		$this->putUUID($this->worldTemplateId);
		$this->putBool($this->enableClientSideChunkGeneration);
		$this->putBool(false); // blockNetworkIdsAreHashes (must be false)
		$this->putBool($this->disableClientSounds);
	}
}
