<?php

/*
 * This file is part of SeAT
 *
 * Copyright (C) 2015 to present Leon Jacobs
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along
 * with this program; if not, write to the Free Software Foundation, Inc.,
 * 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
 */

namespace Seat\Eveapi\Database\Seeders\Sde;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Class MissingRowsSeeder.
 *
 * Adds the fixed rows SeAT and its plugins use which the full Fuzzwork dump leaves out or renames.
 * They come from the last per table dump, sde-20250707-TRANQUILITY, with the flag names ESI uses
 * now. Flag 188 and activity 9 are newer than that dump. ESI jobs use 9 for reactions, blueprints
 * in the SDE use 11.
 *
 * @package Seat\Eveapi\Database\Seeders\Sde
 */
class MissingRowsSeeder extends Seeder
{
    /**
     * activityID, activityName, iconNo, description, published.
     */
    private const ACTIVITIES = [
        [0, 'None', null, 'No activity', 1],
        [1, 'Manufacturing', '18_02', 'Manufacturing', 1],
        [2, 'Researching Technology', '33_02', 'Technological research', 0],
        [3, 'Researching Time Efficiency', '33_02', 'Researching time efficiency', 1],
        [4, 'Researching Material Efficiency', '33_02', 'Researching material efficiency', 1],
        [5, 'Copying', '33_02', 'Copying', 1],
        [6, 'Duplicating', null, 'The process of creating an item, by studying an already existing item.', 0],
        [7, 'Reverse Engineering', '33_02', 'The process of creating a blueprint from an item.', 1],
        [8, 'Invention', '33_02', 'The process of creating a more advanced item based on an existing item', 1],
        [9, 'Reactions', '18_02', 'The process of combining raw and intermediate materials to create advanced components', 1],
        [11, 'Reactions', '18_02', 'The process of combining raw and intermediate materials to create advanced components', 1],
    ];

    /**
     * flagID, flagName, flagText, orderID.
     */
    private const FLAGS = [
        [0, 'AutoFit', 'None', 0],
        [1, 'Wallet', 'Wallet', 10],
        [2, 'OfficeFolder', 'OfficeFolder', 0],
        [3, 'Wardrobe', 'Wardrobe', 0],
        [4, 'Hangar', 'Hangar', 30],
        [5, 'Cargo', 'Cargo', 3000],
        [6, 'Impounded', 'Impounded Offices', 0],
        [7, 'Skill', 'Skill', 15],
        [8, 'Reward', 'Reward', 17],
        [11, 'LoSlot0', 'Low power slot 1', 0],
        [12, 'LoSlot1', 'Low power slot 2', 0],
        [13, 'LoSlot2', 'Low power slot 3', 0],
        [14, 'LoSlot3', 'Low power slot 4', 0],
        [15, 'LoSlot4', 'Low power slot 5', 0],
        [16, 'LoSlot5', 'Low power slot 6', 0],
        [17, 'LoSlot6', 'Low power slot 7', 0],
        [18, 'LoSlot7', 'Low power slot 8', 0],
        [19, 'MedSlot0', 'Medium power slot 1', 0],
        [20, 'MedSlot1', 'Medium power slot 2', 0],
        [21, 'MedSlot2', 'Medium power slot 3', 0],
        [22, 'MedSlot3', 'Medium power slot 4', 0],
        [23, 'MedSlot4', 'Medium power slot 5', 0],
        [24, 'MedSlot5', 'Medium power slot 6', 0],
        [25, 'MedSlot6', 'Medium power slot 7', 0],
        [26, 'MedSlot7', 'Medium power slot 8', 0],
        [27, 'HiSlot0', 'High power slot 1', 0],
        [28, 'HiSlot1', 'High power slot 2', 0],
        [29, 'HiSlot2', 'High power slot 3', 0],
        [30, 'HiSlot3', 'High power slot 4', 0],
        [31, 'HiSlot4', 'High power slot 5', 0],
        [32, 'HiSlot5', 'High power slot 6', 0],
        [33, 'HiSlot6', 'High power slot 7', 0],
        [34, 'HiSlot7', 'High power slot 8', 0],
        [35, 'Fixed Slot', 'Fixed Slot', 0],
        [36, 'AssetSafety', 'Asset Safety', 0],
        [56, 'Capsule', 'Capsule', 0],
        [57, 'Pilot', 'Pilot', 0],
        [61, 'SkillInTraining', 'Skill in training', 0],
        [62, 'CorpDeliveries', 'Corporation Market Deliveries / Returns', 0],
        [63, 'Locked', 'Locked item, can not be moved unless unlocked', 0],
        [64, 'Unlocked', 'Unlocked item, can be moved', 0],
        [70, 'Office Slot 1', 'Office slot 1', 0],
        [71, 'Office Slot 2', 'Office slot 2', 0],
        [72, 'Office Slot 3', 'Office slot 3', 0],
        [73, 'Office Slot 4', 'Office slot 4', 0],
        [74, 'Office Slot 5', 'Office slot 5', 0],
        [75, 'Office Slot 6', 'Office slot 6', 0],
        [76, 'Office Slot 7', 'Office slot 7', 0],
        [77, 'Office Slot 8', 'Office slot 8', 0],
        [78, 'Office Slot 9', 'Office slot 9', 0],
        [79, 'Office Slot 10', 'Office slot 10', 0],
        [80, 'Office Slot 11', 'Office slot 11', 0],
        [81, 'Office Slot 12', 'Office slot 12', 0],
        [82, 'Office Slot 13', 'Office slot 13', 0],
        [83, 'Office Slot 14', 'Office slot 14', 0],
        [84, 'Office Slot 15', 'Office slot 15', 0],
        [85, 'Office Slot 16', 'Office slot 16', 0],
        [86, 'Bonus', 'Bonus', 0],
        [87, 'DroneBay', 'Drone Bay', 0],
        [88, 'Booster', 'Booster', 0],
        [89, 'Implant', 'Implant', 0],
        [90, 'ShipHangar', 'Ship Hangar', 0],
        [91, 'ShipOffline', 'Ship Offline', 0],
        [92, 'RigSlot0', 'Rig power slot 1', 0],
        [93, 'RigSlot1', 'Rig power slot 2', 0],
        [94, 'RigSlot2', 'Rig power slot 3', 0],
        [95, 'RigSlot3', 'Rig power slot 4', 0],
        [96, 'RigSlot4', 'Rig power slot 5', 0],
        [97, 'RigSlot5', 'Rig power slot 6', 0],
        [98, 'RigSlot6', 'Rig power slot 7', 0],
        [99, 'RigSlot7', 'Rig power slot 8', 0],
        [115, 'CorpSAG1', 'Corp Security Access Group 1', 0],
        [116, 'CorpSAG2', 'Corp Security Access Group 2', 0],
        [117, 'CorpSAG3', 'Corp Security Access Group 3', 0],
        [118, 'CorpSAG4', 'Corp Security Access Group 4', 0],
        [119, 'CorpSAG5', 'Corp Security Access Group 5', 0],
        [120, 'CorpSAG6', 'Corp Security Access Group 6', 0],
        [121, 'CorpSAG7', 'Corp Security Access Group 7', 0],
        [122, 'SecondaryStorage', 'Secondary Storage', 0],
        [125, 'SubSystemSlot0', 'Sub system slot 0', 0],
        [126, 'SubSystemSlot1', 'Sub system slot 1', 0],
        [127, 'SubSystemSlot2', 'Sub system slot 2', 0],
        [128, 'SubSystemSlot3', 'Sub system slot 3', 0],
        [129, 'SubSystemSlot4', 'Sub system slot 4', 0],
        [130, 'SubSystemSlot5', 'Sub system slot 5', 0],
        [131, 'SubSystemSlot6', 'Sub system slot 6', 0],
        [132, 'SubSystemSlot7', 'Sub system slot 7', 0],
        [133, 'SpecializedFuelBay', 'Specialized Fuel Bay', 0],
        [134, 'SpecializedOreHold', 'Specialized Asteroid Hold', 0],
        [135, 'SpecializedGasHold', 'Specialized Gas Hold', 0],
        [136, 'SpecializedMineralHold', 'Specialized Mineral Hold', 0],
        [137, 'SpecializedSalvageHold', 'Specialized Salvage Hold', 0],
        [138, 'SpecializedShipHold', 'Specialized Ship Hold', 0],
        [139, 'SpecializedSmallShipHold', 'Specialized Small Ship Hold', 0],
        [140, 'SpecializedMediumShipHold', 'Specialized Medium Ship Hold', 0],
        [141, 'SpecializedLargeShipHold', 'Specialized Large Ship Hold', 0],
        [142, 'SpecializedIndustrialShipHold', 'Specialized Industrial Ship Hold', 0],
        [143, 'SpecializedAmmoHold', 'Specialized Ammo Hold', 0],
        [144, 'StructureActive', 'Structure Active', 0],
        [145, 'StructureInactive', 'Structure Inactive', 0],
        [146, 'JunkyardReprocessed', 'This item was put into a junkyard through reprocession.', 0],
        [147, 'JunkyardTrashed', 'This item was put into a junkyard through being trashed by its owner.', 0],
        [148, 'SpecializedCommandCenterHold', 'Specialized Command Center Hold', 0],
        [149, 'SpecializedPlanetaryCommoditiesHold', 'Specialized Planetary Commodities Hold', 0],
        [150, 'PlanetSurface', 'Planet Surface', 0],
        [151, 'SpecializedMaterialBay', 'Specialized Material Bay', 0],
        [152, 'DustDatabank', 'Dust Character Databank', 0],
        [153, 'DustBattle', 'Dust Character Battle', 0],
        [154, 'QuafeBay', 'Quafe Bay', 0],
        [155, 'FleetHangar', 'Fleet Hangar', 0],
        [156, 'HiddenModifiers', 'Hidden Modifiers', 0],
        [157, 'StructureOffline', 'Structure Offline', 0],
        [158, 'FighterBay', 'Fighter Bay', 0],
        [159, 'FighterTube0', 'Fighter Tube 0', 0],
        [160, 'FighterTube1', 'Fighter Tube 1', 0],
        [161, 'FighterTube2', 'Fighter Tube 2', 0],
        [162, 'FighterTube3', 'Fighter Tube 3', 0],
        [163, 'FighterTube4', 'Fighter Tube 4', 0],
        [164, 'ServiceSlot0', 'Structure service slot 1', 0],
        [165, 'ServiceSlot1', 'Structure service slot 2', 0],
        [166, 'ServiceSlot2', 'Structure service slot 3', 0],
        [167, 'ServiceSlot3', 'Structure service slot 4', 0],
        [168, 'ServiceSlot4', 'Structure service slot 5', 0],
        [169, 'ServiceSlot5', 'Structure service slot 6', 0],
        [170, 'ServiceSlot6', 'Structure service slot 7', 0],
        [171, 'ServiceSlot7', 'Structure service slot 8', 0],
        [172, 'StructureFuel', 'Structure Fuel', 0],
        [173, 'Deliveries', 'Deliveries', 0],
        [174, 'CrateLoot', 'Crate Loot', 0],
        [176, 'BoosterBay', 'Booster Hold', 0],
        [177, 'SubSystemBay', 'Subsystem Hold', 0],
        [178, 'Raffles', 'Raffles Hangar', 0],
        [179, 'FrigateEscapeBay', 'Frigate escape bay Hangar', 0],
        [180, 'StructureDeedBay', 'Structure Deed Bay', 0],
        [181, 'SpecializedIceHold', 'Specialized Ice Hold', 0],
        [182, 'SpecializedAsteroidHold', 'Specialized Asteroid Hold', 0],
        [183, 'MobileDepotHold', 'Mobile Depot', 0],
        [184, 'CorporationGoalDeliveries', 'Corporation Projects Hangar ', 0],
        [185, 'InfrastructureHangar', 'Infrastructure Hold', 0],
        [186, 'MoonMaterialBay', 'Moon Material Bay', 0],
        [187, 'CapsuleerDeliveries', 'Capsuleer Deliveries', 0],
        [188, 'ExpeditionHold', 'Expedition Hold', 0],
    ];

    /**
     * @return void
     */
    public function run()
    {
        // web picks the job icons by these names, so they replace the ones from the dump
        DB::table('ramActivities')->upsert(
            $this->withColumns(['activityID', 'activityName', 'iconNo', 'description', 'published'], self::ACTIVITIES),
            ['activityID']);

        DB::table('invFlags')->insertOrIgnore(
            $this->withColumns(['flagID', 'flagName', 'flagText', 'orderID'], self::FLAGS));
    }

    /**
     * @param  string[]  $columns
     * @param  array  $rows
     * @return array
     */
    private function withColumns(array $columns, array $rows): array
    {
        return array_map(fn ($row) => array_combine($columns, $row), $rows);
    }
}
