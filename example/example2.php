<?php

include '../src/KMeans.php';

$Kmeans = new \Algorithm\KMeans;

$Kmeans->setAttributes(array(
    'x'
));

$Kmeans->setDataFromArgs(1);
$Kmeans->setDataFromArgs(2);
$Kmeans->setDataFromArgs(6);
$Kmeans->setDataFromArgs(7);
$Kmeans->setDataFromArgs(8);
$Kmeans->setDataFromArgs(10);
$Kmeans->setDataFromArgs(15);
$Kmeans->setDataFromArgs(17);
$Kmeans->setDataFromArgs(20);

$Kmeans->setClusterCount(3);

/*
 * Use data at indexes 1, 5, and 7
 * as the initial centroids.
 *
 * These correspond to values:
 * 2, 10, and 17.
 */
$Kmeans->setCentroid(array(1, 5, 7));

echo '<h2>Initial Centroids</h2>';
echo '<pre>';
print_r($Kmeans->getInitialCentroid());
echo '</pre>';

/*
 * Run K-Means with a maximum of 100 iterations.
 */
$Kmeans->setIteration(100);
$Kmeans->run();

echo '<h1>Result</h1>';

echo '<h2>Centroids</h2>';
echo '<pre>';
print_r(array(
    'centroid_result' => $Kmeans->getCentroid()
));
echo '</pre>';

echo '<h2>Iteration Total</h2>';
echo 'Iterations executed: ' . $Kmeans->countIterations();

echo '<h2>Iteration Logs</h2>';
echo '<pre>';
print_r(array(
    'logs' => $Kmeans->catchLogs()
));
echo '</pre>';

echo '<h2>All Results</h2>';
echo '<pre>';
print_r($Kmeans->getAllResults());
echo '</pre>';