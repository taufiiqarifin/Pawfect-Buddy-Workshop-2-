<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Database\Seeders\Concerns\Shared\UploadsSeedImages;
use Database\Seeders\Concerns\AnimalSeeder\SeedsAnimals;
use Database\Seeders\Concerns\AnimalSeeder\BuildsRescueGroups;
use Database\Seeders\Concerns\AnimalSeeder\UpdatesSlotStatus;
use Database\Seeders\Concerns\AnimalSeeder\SeedsMedicalRecords;
use Database\Seeders\Concerns\AnimalSeeder\SeedsVaccinationRecords;
use Database\Seeders\Concerns\AnimalSeeder\AssignsAnimalImages;

class AnimalSeeder extends Seeder
{
    use UploadsSeedImages,
        BuildsRescueGroups,
        UpdatesSlotStatus,
        SeedsMedicalRecords,
        SeedsVaccinationRecords,
        AssignsAnimalImages,
        SeedsAnimals;
}
