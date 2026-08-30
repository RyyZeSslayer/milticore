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

namespace pocketmine\network\bedrock\adapter\v748;

use Closure;
use pocketmine\network\bedrock\adapter\v748\palette\BlockPalette as BlockPalette748;
use pocketmine\network\bedrock\adapter\v748\palette\ItemPalette as ItemPalette748;
use pocketmine\network\bedrock\adapter\v748\protocol\AddItemActorPacket as AddItemActorPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\AddPlayerPacket as AddPlayerPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\AvailableCommandsPacket as AvailableCommandsPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\CraftingDataPacket as CraftingDataPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\CraftingEventPacket as CraftingEventPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\CreativeContentPacket as CreativeContentPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\EmotePacket as EmotePacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\InventoryContentPacket as InventoryContentPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\InventorySlotPacket as InventorySlotPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\InventoryTransactionPacket as InventoryTransactionPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\ItemStackRequestPacket as ItemStackRequestPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\LoginPacket as LoginPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\MobArmorEquipmentPacket as MobArmorEquipmentPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\MobEquipmentPacket as MobEquipmentPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\ProtocolInfo as ProtocolInfo748;
use pocketmine\network\bedrock\adapter\v748\protocol\ResourcePacksInfoPacket as ResourcePacksInfoPacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\StartGamePacket as StartGamePacket748;
use pocketmine\network\bedrock\adapter\v748\protocol\UpdateAttributesPacket as UpdateAttributesPacket748;
use pocketmine\network\bedrock\adapter\v712\Protocol712Adapter; // Предыдущая версия (пример)
use pocketmine\network\bedrock\palette\BlockPalette;
use pocketmine\network\bedrock\protocol\DataPacket;
use pocketmine\network\bedrock\protocol\LevelEventPacket;
use pocketmine\network\bedrock\protocol\LevelSoundEventPacket;
use pocketmine\network\bedrock\protocol\ProtocolInfo;
use pocketmine\network\bedrock\protocol\UpdateBlockPacket;
use pocketmine\utils\Binary;
use function property_exists;

class Protocol748Adapter extends Protocol712Adapter
{
    public const PROTOCOL_VERSION = 748;

    // Пакеты, которые были удалены или заменены в новой версии
    protected const OLD_PACKETS = [
        // Пример: если какой-то пакет удалён
        // ProtocolInfo712::SOME_OLD_PACKET => true,
    ];

    // Новые пакеты, которые появились в этой версии (игнорируем при отправке с сервера)
    protected const NEW_PACKETS = [
        ProtocolInfo::CAMERA_AIM_ASSIST_PACKET => true,
        ProtocolInfo::CONTAINER_REGISTRY_CLEANUP_PACKET => true,
    ];

    // Маппинг пакетов: старый PID -> новый класс пакета
    protected const PACKET_MAP = [
        ProtocolInfo748::ADD_ITEM_ACTOR_PACKET => AddItemActorPacket748::class,
        ProtocolInfo748::ADD_PLAYER_PACKET => AddPlayerPacket748::class,
        ProtocolInfo748::AVAILABLE_COMMANDS_PACKET => AvailableCommandsPacket748::class,
        ProtocolInfo748::CRAFTING_DATA_PACKET => CraftingDataPacket748::class,
        ProtocolInfo748::CRAFTING_EVENT_PACKET => CraftingEventPacket748::class,
        ProtocolInfo748::CREATIVE_CONTENT_PACKET => CreativeContentPacket748::class,
        ProtocolInfo748::EMOTE_PACKET => EmotePacket748::class,
        ProtocolInfo748::INVENTORY_CONTENT_PACKET => InventoryContentPacket748::class,
        ProtocolInfo748::INVENTORY_SLOT_PACKET => InventorySlotPacket748::class,
        ProtocolInfo748::INVENTORY_TRANSACTION_PACKET => InventoryTransactionPacket748::class,
        ProtocolInfo748::ITEM_STACK_REQUEST_PACKET => ItemStackRequestPacket748::class,
        ProtocolInfo748::LOGIN_PACKET => LoginPacket748::class,
        ProtocolInfo748::MOB_ARMOR_EQUIPMENT_PACKET => MobArmorEquipmentPacket748::class,
        ProtocolInfo748::MOB_EQUIPMENT_PACKET => MobEquipmentPacket748::class,
        ProtocolInfo748::RESOURCE_PACKS_INFO_PACKET => ResourcePacksInfoPacket748::class,
        ProtocolInfo748::START_GAME_PACKET => StartGamePacket748::class,
        ProtocolInfo748::UPDATE_ATTRIBUTES_PACKET => UpdateAttributesPacket748::class,
    ];

    public function __construct()
    {
        parent::__construct();

        // Инициализируем палитры блоков и предметов для этой версии
        BlockPalette748::lazyInit();
        ItemPalette748::lazyInit();
    }

    /**
     * Обработка входящих пакетов (от клиента к серверу)
     */
    public function processClientToServer(string $buf): ?DataPacket
    {
        $offset = 0;
        $pid = Binary::readUnsignedVarInt($buf, $offset);

        // Игнорируем устаревшие пакеты
        if (isset(self::OLD_PACKETS[$pid])) {
            return null;
        }

        // Если пакет есть в маппинге - создаём его экземпляр
        if (isset(self::PACKET_MAP[$pid])) {
            $class = self::PACKET_MAP[$pid];
            return new $class($buf);
        }

        // Иначе передаём родительскому адаптеру
        return parent::processClientToServer($buf);
    }

    /**
     * Обработка исходящих пакетов (от сервера к клиенту)
     */
    public function processServerToClient(DataPacket $packet): ?DataPacket
    {
        $pid = $packet->pid();

        // Игнорируем новые пакеты, которые клиент не поймёт
        if (isset(self::NEW_PACKETS[$pid])) {
            return null;
        }

        // Если пакет есть в маппинге - конвертируем его
        if (isset(self::PACKET_MAP[$pid])) {
            $class = self::PACKET_MAP[$pid];
            
            $pk = new $class();
            foreach ($packet as $k => $v) {
                // Пропускаем служебные поля
                if ($k === "isEncoded" || $k === "wasDecoded" || $k === "buffer" || $k === "offset") {
                    continue;
                }

                if (property_exists($pk, $k)) {
                    $pk->{$k} = $v;
                }
            }

            return $pk;
        }

        // Иначе передаём родительскому адаптеру
        return parent::processServerToClient($packet);
    }

    /**
     * Преобразование ID блока из родительской версии в текущую
     */
    public function translateBlockId(int $runtimeId): int
    {
        BlockPalette::getLegacyFromRuntimeId($runtimeId, $id, $meta);
        return BlockPalette748::getRuntimeFromLegacyId($id, $meta);
    }

    /**
     * Обработка пакетов, содержащих ID блоков
     */
    protected function processBlocks(DataPacket $packet, bool $clientToServer): void
    {
        if ($clientToServer) {
            // Клиент -> Сервер: конвертируем из 748 в родительскую версию
            $c = function (int $runtimeId): int {
                BlockPalette748::getLegacyFromRuntimeId($runtimeId, $id, $meta);
                return BlockPalette::getRuntimeFromLegacyId($id, $meta);
            };

            if (!$packet->wasDecoded) {
                $packet->decode();
            }
        } else {
            // Сервер -> Клиент: конвертируем из родительской версии в 748
            $c = Closure::fromCallable([$this, "translateBlockId"]);
        }

        // Обработка конкретных типов пакетов
        if ($packet instanceof LevelSoundEventPacket) {
            if ($packet->sound === LevelSoundEventPacket::SOUND_HIT || 
                $packet->sound === LevelSoundEventPacket::SOUND_PLACE) {
                $packet->extraData = $c($packet->extraData);
            }
        } elseif ($packet instanceof UpdateBlockPacket) {
            $packet->blockRuntimeId = $c($packet->blockRuntimeId);
        } elseif ($packet instanceof LevelEventPacket) {
            if ($packet->evid === LevelEventPacket::EVENT_PARTICLE_PUNCH_BLOCK) {
                $face = $packet->data >> 24;
                $packet->data = $c($packet->data & 0xffffff) | ($face << 24);
            } elseif ($packet->evid === LevelEventPacket::EVENT_PARTICLE_DESTROY) {
                $packet->data = $c($packet->data);
            }
        }
    }

    public function getChunkProtocol(): int
    {
        return self::PROTOCOL_VERSION;
    }

    public function getProtocolVersion(): int
    {
        return self::PROTOCOL_VERSION;
    }
}