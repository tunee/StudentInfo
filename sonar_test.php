<?php

function sonarTest(int $amount): string
{
    $curl = curl_init("https://example.com");
    curl_setopt($curl, CURLOPT_TIMEOUT, max(1, $amount));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);

    return (string) curl_exec($curl);
}