<?php

/*
 *               _ __             __   ____
 *              / //__  __ _____ / /__/_  /_    ____ ___  ___
 *             / // / / // // -_) //_/ / /_/ /\/\// -_(_-< / -_)
 *            /_// \_, //_//\__/_/\_\____\__/___/\__/___/ \__/
 *                /___/
 *
 * This file is part of CrystalCore.
 *
 * CrystalCore is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author CrystalTeam
 * @link https://github.com/CrystalTeam/CrystalCore
 * @license GNU Lesser General Public License v3.0
 */

declare(strict_types=1);

namespace pocketmine\network\bedrock\adapter\v671\protocol;

#include <rules/DataPacket.h>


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
}

