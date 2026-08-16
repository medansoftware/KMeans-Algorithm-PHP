<?php

include '../src/KMeans.php';

$Kmeans = new \Algorithm\KMeans;

$Kmeans->setAttributes(array(
    'A',
    'B'
));

$Kmeans->setDataFromArgs(1, 1);
$Kmeans->setDataFromArgs(2, 1);
$Kmeans->setDataFromArgs(4, 3);
$Kmeans->setDataFromArgs(5, 4);

$Kmeans->setClusterCount(2);

/*
 * Select data points at index 0 and 1 as initial centroids.
 *
 * If this is not specified, K-Means will generate
 * random initial centroids automatically.
 */
$Kmeans->setCentroid(0, 1);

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
echo '<hr>';

echo '<h2>Centroids</h2>';
echo '<pre>';
print_r($Kmeans->getCentroid());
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