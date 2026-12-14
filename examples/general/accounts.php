<?php

use Mailtrap\Config;
use Mailtrap\Helper\ResponseHelper;
use Mailtrap\MailtrapGeneralClient;
use Mailtrap\RegionAwareConfigInterface;

require __DIR__ . '/../../vendor/autoload.php';

$config = new Config($_ENV['MAILTRAP_API_KEY']); #your API token from here https://mailtrap.io/api-tokens
$generalAccounts = (new MailtrapGeneralClient($config))->accounts();

/**
 * Get a list of your Mailtrap accounts.
 *
 * GET https://mailtrap.io/api/accounts
 */
try {
    $response = $generalAccounts->getList();

    var_dump(ResponseHelper::toArray($response)); // body (array)
} catch (Exception $e) {
    echo 'Caught exception: ',  $e->getMessage(), "\n";
}


/**
 * Get a list of your Mailtrap accounts (EU data region).
 *
 * An account registered in the EU data region works only with the EU hosts (eu.mailtrap.io).
 * Every API that takes a Config (general, sandbox management, inbound, domains, contacts...) needs the same setRegion().
 *
 * GET https://eu.mailtrap.io/api/accounts
 */
$euConfig = (new Config($_ENV['MAILTRAP_API_KEY'])) #your API token from here https://eu.mailtrap.io/settings/api-tokens
    ->setRegion(RegionAwareConfigInterface::REGION_EU);
$euGeneralAccounts = (new MailtrapGeneralClient($euConfig))->accounts();

try {
    $response = $euGeneralAccounts->getList();

    var_dump(ResponseHelper::toArray($response)); // body (array)
} catch (Exception $e) {
    echo 'Caught exception: ',  $e->getMessage(), "\n";
}
