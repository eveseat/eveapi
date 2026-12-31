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

namespace Seat\Eveapi\Commands\Eve\Update;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Console\Command;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Seat\Eveapi\Database\Seeders\Sde\MissingRowsSeeder;
use Seat\Eveapi\Models\Sde\MapDenormalize;
use Seat\Services\Helpers\AnalyticsContainer;
use Seat\Services\Jobs\Analytics;
use Seat\Services\Settings\Seat;

/**
 * Class Sde.
 *
 * @package Seat\Eveapi\Commands\Eve\Update
 */
class Sde extends Command
{
    use DispatchesJobs;

    /**
     * @var string
     */
    const SDE_REPOSITORY = 'https://www.fuzzwork.co.uk/dump/:version/';

    /**
     * The tables SeAT needs, out of all those in the dump.
     *
     * @var string[]
     */
    const SDE_TABLES = [
        'chrFactions', 'dgmTypeAttributes', 'dgmTypeEffects', 'invCategories', 'invContrabandTypes',
        'invControlTowerResourcePurposes', 'invControlTowerResources', 'invFlags', 'invGroups', 'invItems',
        'invMarketGroups', 'invMetaGroups', 'invMetaTypes', 'invNames', 'invPositions', 'invTypeMaterials',
        'invTypeReactions', 'invTypes', 'invUniqueNames', 'mapDenormalize', 'ramActivities', 'staStations',
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'eve:update:sde
                            {--local : Check the local config file for the version string}
                            {--force : Force re-installation of an existing SDE version}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Updates the EVE Online SDE Data';

    /**
     * The Guzzle Instance.
     *
     * @var
     */
    protected $guzzle;

    /**
     * The response Json from the resources repo.
     *
     * @var
     */
    protected $json;

    /**
     * The SDE file storage path.
     *
     * @var
     */
    protected $storage_path;

    /**
     * @var string
     */
    protected $sde_version;

    /**
     * Create a new command instance.
     */
    public function __construct()
    {

        parent::__construct();

    }

    /**
     * Query the eveseat/resources repository for SDE
     * related information.
     *
     * @throws \Seat\Services\Exceptions\SettingException
     */
    public function handle()
    {

        // Start by warning the user about the command that will be run
        $this->comment('Warning! This Laravel command uses exec() to execute a ');
        $this->comment('shell command to import an extracted dump. Due');
        $this->comment('to the way the command is constructed, should someone ');
        $this->comment('view the current running processes of your server, they ');
        $this->comment('will be able to see your SeAT database users password.');
        $this->line('');
        $this->line('Ensure that you understand this before continuing.');

        // Test that we have valid Database details. An exception
        // will be thrown if this fails.
        DB::connection()->getDatabaseName();

        if (DB::connection()->getDriverName() != 'mysql') {

            $this->error('Unsupported database driver: ' . DB::connection()->getDriverName());

            return $this::FAILURE;
        }

        if (! $this->confirm('Are you sure you want to update to the latest EVE SDE?', true)) {

            $this->warn('Exiting');

            return $this::SUCCESS;
        }

        // a local pin skips the resources repo, empty means unset
        if ($this->option('local'))
            $this->sde_version = trim(env('SDE_VERSION', '')) ?: null;

        if (! is_null($this->sde_version)) {

            $this->comment('Using locally sourced version number of: ' . $this->sde_version);

        } else {

            if ($this->option('local'))
                $this->warn('Unable to determine the version number override. ' .
                    'Using the version published by the resources repository.');

            // Request the json from eveseat/resources
            $this->json = $this->getJsonResource();

            // Ensure we got a response, else fail.
            if (! $this->json) {

                return $this->keepInstalledSde('Unable to reach the resources endpoint.');
            }

            $this->sde_version = $this->json->sde_version ?? null;
        }

        // older manifests have no pinned build
        if (is_null($this->sde_version)) {

            return $this->keepInstalledSde('No SDE version is available. Publish one in the resources ' .
                'repository, or pin a build in SDE_VERSION and run this command with --local.');
        }

        // Avoid an existing SDE to be accidentally installed again
        // except if the user explicitly ask for it
        if ($this->sde_version == Seat::get('installed_sde') &&
            $this->option('force') == false &&
            $this->allSdeTablesExist()
        ) {

            $this->warn('You are already running the latest SDE version.');
            $this->warn('If you want to install it again, run this command with --force argument.');

            return $this::SUCCESS;
        }

        // Ask for a confirmation before installing an existing SDE version
        if ($this->option('force') == true) {

            $this->warn('You will re-download and install the current SDE version.');

            if (! $this->confirm('Are you sure ?', true)) {

                $this->info('Nothing has been updated.');

                return $this::SUCCESS;
            }
        }

        // Show a final confirmation with some info on what
        // we are going to be doing.
        $this->info('The local SDE data will be updated to ' . $this->sde_version);
        $this->info('The complete Fuzzwork dump will be downloaded and restored.');
        $this->line('');

        $this->info(sprintf('The SDE will be imported to mysql://%s@%s:%d/%s',
            config('database.connections.mysql.username'),
            config('database.connections.mysql.host'),
            config('database.connections.mysql.port'),
            config('database.connections.mysql.database')));

        if (! $this->confirm('Does the above look OK?', true)) {

            $this->warn('Exiting');

            return $this::SUCCESS;
        }

        if (! $this->isStorageOk()) {

            $this->error('Storage path is not OK. Please check permissions');

            return $this::INVALID;
        }

        // Download the SDE's
        if (! $this->getSde()) {

            return $this->keepInstalledSde('The dump for ' . $this->sde_version . ' could not be downloaded. ' .
                'Check that the build exists and that the version includes the full timestamp, ' .
                'such as 3494416_20260904_133001.');
        }

        // an import that stops part way leaves tables from two builds, so neither is installed
        Seat::set('installed_sde', null);
        Seat::set('installed_ccp_sde', null);

        if (! $this->importSde() || ! $this->allSdeTablesExist()) {

            $this->error('The SDE import failed. It will be tried again on the next run.');

            return $this::FAILURE;
        }

        (new MissingRowsSeeder)->run();

        $this->explodeMap();

        Seat::set('installed_sde', $this->sde_version);

        $this->line('SDE Update Command Complete');

        // Analytics
        dispatch(new Analytics((new AnalyticsContainer)
            ->set('type', 'event')
            ->set('ec', 'queues')
            ->set('ea', 'update_sde')
            ->set('el', 'console')
            ->set('ev', $this->sde_version)));

        return $this::SUCCESS;
    }

    /**
     * Report a build that could not be fetched. The containers run this command when they
     * start, so it only fails when there is no SDE to carry on with.
     *
     * @param  string  $reason
     * @return int
     */
    private function keepInstalledSde(string $reason): int
    {
        $this->error($reason);
        Log::error('SDE update: ' . $reason);

        if (is_null(Seat::get('installed_sde')) || ! $this->allSdeTablesExist())
            return $this::FAILURE;

        $this->warn('The installed SDE was kept. The update will be tried again on the next run.');

        return $this::SUCCESS;
    }

    /**
     * @return bool
     */
    private function allSdeTablesExist(): bool
    {
        foreach (self::SDE_TABLES as $table) {
            if (! Schema::hasTable($table))
                return false;
        }

        return true;
    }

    /**
     * Query the eveseat/resources repository for SDE
     * related information.
     *
     * @return mixed
     */
    public function getJsonResource()
    {

        try {
            $result = $this->getGuzzle()->request('GET',
                'https://raw.githubusercontent.com/eveseat/resources/master/sde.json', [
                    'headers' => ['Accept' => 'application/json'],
                ]);
        } catch (GuzzleException $e) {
            return null;
        }

        if ($result->getStatusCode() != 200)
            return null;

        return json_decode($result->getBody());
    }

    /**
     * Get an instance of Guzzle.
     *
     * @return \GuzzleHttp\Client
     */
    public function getGuzzle()
    {

        if ($this->guzzle)
            return $this->guzzle;

        // give up on a stalled download, the containers wait for this command when they start
        $this->guzzle = new Client([
            'connect_timeout' => 10,
            'curl' => [
                CURLOPT_LOW_SPEED_LIMIT => 1024,
                CURLOPT_LOW_SPEED_TIME => 30,
            ],
        ]);

        return $this->guzzle;

    }

    /**
     * Check that the storage path is ok. I needed it
     * will be automatically created.
     *
     * @return bool
     */
    public function isStorageOk()
    {

        $storage = storage_path() . '/sde/' . $this->sde_version . '/';
        $this->info('Storage path is: ' . $storage);

        if (File::isWritable(storage_path())) {

            // Check that the path exists
            if (! File::exists($storage))
                File::makeDirectory($storage, 0755, true);

            // Set the storage path
            $this->storage_path = $storage;

            return true;

        }

        return false;
    }

    /**
     * Download the EVE Sde from Fuzzwork and save it
     * in the storage_path/sde folder.
     *
     * @return bool
     */
    public function getSde()
    {

        $this->line('Downloading...');

        $url = str_replace(':version', $this->sde_version, $this->json->url ?? self::SDE_REPOSITORY) . $this->getSdeFileName();
        $archive_path = $this->storage_path . $this->getSdeFileName();
        $bar = null;

        try {
            $this->getGuzzle()->request('GET', $url, [
                'sink' => $archive_path,
                // one big file, so count bytes
                'progress' => function ($download_total, $downloaded) use (&$bar) {

                    if ($download_total == 0)
                        return;

                    $bar ??= $this->getProgressBar($download_total);
                    $bar->setProgress($downloaded);
                },
            ]);
        } catch (\RuntimeException $e) {

            // failed requests, and a file that can't be written
            $this->error('Unable to download ' . $url . ': ' . $e->getMessage());

            return false;
        }

        $bar?->finish();
        $this->line('');

        // make sure the download is intact before importing it
        exec('gzip -t ' . escapeshellarg($archive_path), $output, $exit_code);

        if ($exit_code !== 0) {

            $this->error('The downloaded dump is not a valid gzip archive.');

            return false;
        }

        return true;
    }

    /**
     * @return string
     */
    private function getSdeFileName()
    {
        return 'sdeyaml_mysql_' . $this->sde_version . '.sql.gz';
    }

    /**
     * Get a new progress bar to display based on the
     * amount of iterations we expect to use.
     *
     * @param  $iterations
     * @return \Symfony\Component\Console\Helper\ProgressBar
     */
    public function getProgressBar($iterations)
    {

        $bar = $this->output->createProgressBar($iterations);

        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s% %memory:6s%');

        return $bar;
    }

    /**
     * Extract the SDE files downloaded and run the MySQL command
     * to import them into the database.
     *
     * @return bool
     */
    public function importSde()
    {

        $this->line('Importing...');

        $archive_path = $this->storage_path . $this->getSdeFileName();

        // Older clients don't know the sandbox line. SeAT's own tables use utf8mb4_unicode_ci,
        // and text columns can't be compared across collations.
        $filter = "sed -e '1{/enable the sandbox mode/d}' -e '/^) ENGINE=/s/utf8mb4_general_ci/utf8mb4_unicode_ci/'";

        // e.g. gzip -dc /tmp/sample.sql.gz | sed ... | mysql -u root -h 127.0.0.1 seat
        $import_command = 'gzip -dc ' . escapeshellarg($archive_path) . ' | LC_ALL=C ' . $filter .
            ' | mysql -u ' . escapeshellarg(config('database.connections.mysql.username')) .
            // Check if the password is longer than 0. If not, don't specify the -p flag
            (strlen(config('database.connections.mysql.password')) ? ' -p' : '')
            // Append this regardless. Escape special chars in the password too.
            . escapeshellarg(config('database.connections.mysql.password')) .
            ' -h ' . escapeshellarg(config('database.connections.mysql.host')) .
            ' -P ' . escapeshellarg(config('database.connections.mysql.port')) .
            ' ' . escapeshellarg(config('database.connections.mysql.database'));

        // Run the command... (*scared_face*)
        // with pipefail, a failure anywhere in the pipe counts and not only one from mysql
        exec('bash -o pipefail -c ' . escapeshellarg($import_command), $output, $exit_code);

        if ($exit_code !== 0) {

            $this->error('Warning: Import failed with exit code ' .
                $exit_code . ' and command outut: ' . implode('\n', $output));

            return false;
        }

        return true;
    }

    /**
     * Explode mapDenormalize table into celestial sub-tables.
     */
    private function explodeMap()
    {
        // extract regions
        DB::table('regions')->truncate();
        DB::table('regions')
            ->insertUsing([
                'region_id', 'name',
            ], DB::table('mapDenormalize')->where('groupID', MapDenormalize::REGION)
                ->select('itemID', 'itemName'));

        // extract constellations
        DB::table('constellations')->truncate();
        DB::table('constellations')
            ->insertUsing([
                'constellation_id', 'region_id', 'name',
            ], DB::table('mapDenormalize')->where('groupID', MapDenormalize::CONSTELLATION)
                ->select('itemID', 'regionID', 'itemName'));

        // extract solar systems
        DB::table('solar_systems')->truncate();
        DB::table('solar_systems')
            ->insertUsing([
                'system_id', 'constellation_id', 'region_id', 'name', 'security',
            ], DB::table('mapDenormalize')->where('groupID', MapDenormalize::SYSTEM)
                ->select('itemID', 'constellationID', 'regionID', 'itemName', 'security'));

        // extract stars
        DB::table('stars')->truncate();
        DB::table('stars')
            ->insertUsing([
                'star_id', 'system_id', 'constellation_id', 'region_id', 'name', 'type_id',
            ], DB::table('mapDenormalize')->where('groupID', MapDenormalize::SUN)
                ->select('itemID', 'solarSystemID', 'constellationID', 'regionID', 'itemName', 'typeID'));

        // extract planets
        DB::table('planets')->truncate();
        DB::table('planets')
            ->insertUsing([
                'planet_id', 'system_id', 'constellation_id', 'region_id', 'name', 'type_id',
                'x', 'y', 'z', 'radius', 'celestial_index',
            ], DB::table('mapDenormalize')->where('groupID', MapDenormalize::PLANET)
                ->select('itemID', 'solarSystemID', 'constellationID', 'regionID', 'itemName', 'typeID',
                    'x', 'y', 'z', 'radius', 'celestialIndex'));

        // extract moons
        DB::table('moons')->truncate();
        DB::table('moons')
            ->insertUsing([
                'moon_id', 'planet_id', 'system_id', 'constellation_id', 'region_id', 'name', 'type_id',
                'x', 'y', 'z', 'radius', 'celestial_index', 'orbit_index',
            ], DB::table('mapDenormalize')->where('groupID', MapDenormalize::MOON)
                ->select('itemID', 'orbitID', 'solarSystemID', 'constellationID', 'regionID', 'itemName', 'typeID',
                    'x', 'y', 'z', 'radius', 'celestialIndex', 'orbitIndex'));
    }
}
