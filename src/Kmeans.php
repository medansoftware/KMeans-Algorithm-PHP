<?php

namespace Algorithm;

/**
 * K-Means clustering algorithm.
 *
 * @package Algorithm
 * @category Library
 * @author Agung Dirgantara <agungmasda29@gmail.com>
 */
class KMeans
{
    /**
     * Dataset attributes.
     *
     * @var array
     */
    protected $attributes = array();

    /**
     * Dataset.
     *
     * @var array
     */
    protected $data = array();

    /**
     * Algorithm logs.
     *
     * @var array
     */
    protected $logs = array(
        'iterations' => array(),
        'clusters' => array(),
        'centroids' => array()
    );

    /**
     * Number of clusters.
     *
     * @var int
     */
    protected $cluster = 3;

    /**
     * Current centroids.
     *
     * @var array
     */
    protected $centroids = array();

    /**
     * Initial centroids.
     *
     * @var array
     */
    protected $initialCentroids = array();

    /**
     * Final centroids.
     *
     * @var array
     */
    protected $result = array();

    /**
     * Indicates whether the algorithm has converged.
     *
     * @var bool
     */
    protected $success = false;

    /**
     * Maximum number of iterations.
     *
     * @var int
     */
    protected $iteration = 100;

    /**
     * Convergence tolerance.
     *
     * @var float
     */
    protected $tolerance = 0.000001;

    /**
     * Set dataset attributes.
     *
     * @param array $attributes
     * @return KMeans
     */
    public function setAttributes($attributes = array())
    {
        if (!is_array($attributes) || empty($attributes)) {
            throw new \InvalidArgumentException(
                'Attributes must be a non-empty array.'
            );
        }

        $attributes = array_values($attributes);

        if (count($attributes) !== count(array_unique($attributes))) {
            throw new \InvalidArgumentException(
                'Attribute names must be unique.'
            );
        }

        $this->attributes = $attributes;

        return $this;
    }

    /**
     * Add a data row using method arguments.
     *
     * The number of arguments must match the number of attributes.
     *
     * @return KMeans
     */
    public function setDataFromArgs()
    {
        $arguments = func_get_args();

        if (empty($this->attributes)) {
            throw new \RuntimeException(
                'Attributes must be set before adding data.'
            );
        }

        if (count($arguments) !== count($this->attributes)) {
            throw new \InvalidArgumentException(
                'The number of data values must match the number of attributes.'
            );
        }

        $data = array();

        foreach ($this->attributes as $key => $attribute) {
            if (!is_numeric($arguments[$key])) {
                throw new \InvalidArgumentException(
                    'All data values must be numeric.'
                );
            }

            $data[$attribute] = $arguments[$key] + 0;
        }

        $this->data[] = $data;

        return $this;
    }

    /**
     * Set the number of clusters.
     *
     * @param int $cluster
     * @return KMeans
     */
    public function setClusterCount($cluster = null)
    {
        if (!is_int($cluster) && !ctype_digit((string) $cluster)) {
            throw new \InvalidArgumentException(
                'Cluster count must be a positive integer.'
            );
        }

        $cluster = (int) $cluster;

        if ($cluster < 1) {
            throw new \InvalidArgumentException(
                'Cluster count must be greater than zero.'
            );
        }

        if (!empty($this->data) && $cluster > count($this->data)) {
            throw new \InvalidArgumentException(
                'Cluster count cannot be greater than the number of data points.'
            );
        }

        $this->cluster = $cluster;

        return $this;
    }

    /**
     * Set the maximum number of iterations.
     *
     * @param int $iteration
     * @return KMeans
     */
    public function setIteration($iteration = 100)
    {
        if (!is_int($iteration) && !ctype_digit((string) $iteration)) {
            throw new \InvalidArgumentException(
                'Iteration count must be a positive integer.'
            );
        }

        $iteration = (int) $iteration;

        if ($iteration < 1) {
            throw new \InvalidArgumentException(
                'Iteration count must be greater than zero.'
            );
        }

        $this->iteration = $iteration;

        return $this;
    }

    /**
     * Set convergence tolerance.
     *
     * @param float $tolerance
     * @return KMeans
     */
    public function setTolerance($tolerance = 0.000001)
    {
        if (!is_numeric($tolerance) || $tolerance < 0) {
            throw new \InvalidArgumentException(
                'Tolerance must be a non-negative numeric value.'
            );
        }

        $this->tolerance = (float) $tolerance;

        return $this;
    }

    /**
     * Set initial centroids.
     *
     * Supported formats:
     *
     * 1. Data indexes:
     *    setCentroid(0, 5, 10)
     *
     * 2. Array of data indexes:
     *    setCentroid(array(0, 5, 10))
     *
     * 3. Array of centroid values:
     *    setCentroid(array(
     *        array('x' => 10, 'y' => 20),
     *        array('x' => 50, 'y' => 60)
     *    ))
     *
     * @param mixed $centroids
     * @return KMeans
     */
    public function setCentroid($centroids = null)
    {
        $arguments = func_get_args();

        if (empty($this->data)) {
            throw new \RuntimeException(
                'Data must be added before setting centroids.'
            );
        }

        if (empty($this->attributes)) {
            throw new \RuntimeException(
                'Attributes must be set before setting centroids.'
            );
        }

        /*
         * Multiple arguments are interpreted as data indexes.
         */
        if (count($arguments) > 1) {
            if (count($arguments) !== $this->cluster) {
                throw new \InvalidArgumentException(
                    'The number of centroid indexes must match the cluster count.'
                );
            }

            $this->centroids = array();

            foreach ($arguments as $index) {
                $this->centroids[] = $this->getDataByIndex($index);
            }

            $this->initialCentroids = $this->centroids;

            return $this;
        }

        /*
         * Generate random centroids when no argument is provided.
         */
        if ($centroids === null) {
            return $this->generateCentroids();
        }

        if (!is_array($centroids)) {
            throw new \InvalidArgumentException(
                'Centroids must be provided as an array.'
            );
        }

        /*
         * A flat array is interpreted as data indexes.
         */
        if ($this->isCentroidIndexArray($centroids)) {
            if (count($centroids) !== $this->cluster) {
                throw new \InvalidArgumentException(
                    'The number of centroid indexes must match the cluster count.'
                );
            }

            $this->centroids = array();

            foreach ($centroids as $index) {
                $this->centroids[] = $this->getDataByIndex($index);
            }

            $this->initialCentroids = $this->centroids;

            return $this;
        }

        /*
         * Otherwise, the array is interpreted as actual centroid values.
         */
        if (count($centroids) !== $this->cluster) {
            throw new \InvalidArgumentException(
                'The number of centroids must match the cluster count.'
            );
        }

        foreach ($centroids as $centroid) {
            $this->validateCentroid($centroid);
        }

        $this->centroids = array_values($centroids);
        $this->initialCentroids = $this->centroids;

        return $this;
    }

    /**
     * Generate random initial centroids using distinct data points.
     *
     * @return KMeans
     */
    public function generateCentroids()
    {
        $this->validateReadyForClustering();

        if ($this->cluster > count($this->data)) {
            throw new \InvalidArgumentException(
                'Cluster count cannot be greater than the number of data points.'
            );
        }

        $indexes = array_keys($this->data);
        shuffle($indexes);

        $this->centroids = array();

        for ($i = 0; $i < $this->cluster; $i++) {
            $index = $indexes[$i];
            $this->centroids[] = $this->data[$index];
        }

        $this->initialCentroids = $this->centroids;

        return $this;
    }

    /**
     * Assign every data point to its nearest centroid.
     *
     * @return array
     */
    public function generateCluster()
    {
        if (empty($this->centroids)) {
            throw new \RuntimeException(
                'Centroids must be initialized before generating clusters.'
            );
        }

        $clusters = array();

        foreach ($this->data as $key => $row) {
            $minimumDistance = null;
            $clusterId = 0;

            foreach ($this->centroids as $index => $centroid) {
                $distance = $this->countDistance($row, $centroid);

                if ($minimumDistance === null || $distance < $minimumDistance) {
                    $minimumDistance = $distance;
                    $clusterId = $index;
                }
            }

            $clusters[$key] = $clusterId;
        }

        return $clusters;
    }

    /**
     * Calculate new centroids from the assigned clusters.
     *
     * Empty clusters retain their previous centroid.
     *
     * @param array $centroid
     * @param array $group
     * @return array
     */
    public function newCentroid($centroid, $group)
    {
        $newCentroids = array();

        for ($i = 0; $i < $this->cluster; $i++) {
            /*
             * Keep the previous centroid if the cluster is empty.
             */
            if (empty($group[$i])) {
                $newCentroids[$i] = $centroid[$i];
                continue;
            }

            $count = count($group[$i]);
            $newCentroid = array();

            foreach ($this->attributes as $attribute) {
                $sum = 0;

                foreach ($group[$i] as $row) {
                    $sum += $row[$attribute];
                }

                $newCentroid[$attribute] = $sum / $count;
            }

            $newCentroids[$i] = $newCentroid;
        }

        return $newCentroids;
    }

    /**
     * Calculate squared Euclidean distance between a data point
     * and a centroid.
     *
     * The square root is intentionally omitted because only
     * relative distances are required for cluster assignment.
     *
     * @param array $dataInK
     * @param array $clusterInK
     * @return float
     */
    public function countDistance($dataInK, $clusterInK)
    {
        $distance = 0;

        foreach ($this->attributes as $attribute) {
            $difference = $dataInK[$attribute] - $clusterInK[$attribute];

            $distance += $difference * $difference;
        }

        return $distance;
    }

    /**
     * Run the K-Means algorithm.
     *
     * @return KMeans
     */
    public function run()
    {
        $this->validateReadyForClustering();

        if (empty($this->centroids)) {
            $this->generateCentroids();
        }

        /*
         * Reset previous run state while preserving the configuration.
         */
        $this->logs = array(
            'iterations' => array(),
            'clusters' => array(),
            'centroids' => array()
        );

        $this->result = array();
        $this->success = false;

        for ($iteration = 1; $iteration <= $this->iteration; $iteration++) {

            $this->logs['iterations'][] = $iteration;

            /*
             * Step 1: Assign every data point to the nearest centroid.
             */
            $clusters = $this->generateCluster();

            /*
             * Step 2: Group data points according to their cluster.
             */
            $group = array();

            for ($i = 0; $i < $this->cluster; $i++) {
                $group[$i] = array();
            }

            foreach ($clusters as $dataKey => $clusterId) {
                $group[$clusterId][$dataKey] = $this->data[$dataKey];
            }

            $logIteration = 'iteration_' . $iteration;

            $this->logs['clusters'][$logIteration] = $group;

            /*
             * Step 3: Calculate new centroids.
             */
            $newCentroids = $this->newCentroid(
                $this->centroids,
                $group
            );

            /*
             * Step 4: Check whether the centroids have converged.
             */
            $converged = $this->centroidsEqual(
                $this->centroids,
                $newCentroids
            );

            /*
             * Store the newly calculated centroids in the log.
             */
            $this->logs['centroids'][$logIteration] = $newCentroids;

            /*
             * Step 5: Update centroids.
             */
            $this->centroids = $newCentroids;

            if ($converged) {
                $this->success = true;
                break;
            }
        }

        $this->result = $this->centroids;

        return $this;
    }

    /**
     * Compare two sets of centroids using the configured tolerance.
     *
     * @param array $oldCentroids
     * @param array $newCentroids
     * @return bool
     */
    protected function centroidsEqual($oldCentroids, $newCentroids)
    {
        if (count($oldCentroids) !== count($newCentroids)) {
            return false;
        }

        foreach ($oldCentroids as $index => $oldCentroid) {
            foreach ($this->attributes as $attribute) {
                $difference = abs(
                    $oldCentroid[$attribute] -
                    $newCentroids[$index][$attribute]
                );

                if ($difference > $this->tolerance) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Validate the algorithm configuration before execution.
     *
     * @return void
     */
    protected function validateReadyForClustering()
    {
        if (empty($this->attributes)) {
            throw new \RuntimeException(
                'Attributes must be set before running K-Means.'
            );
        }

        if (empty($this->data)) {
            throw new \RuntimeException(
                'At least one data point is required.'
            );
        }

        if ($this->cluster < 1) {
            throw new \RuntimeException(
                'Cluster count must be greater than zero.'
            );
        }

        if ($this->cluster > count($this->data)) {
            throw new \RuntimeException(
                'Cluster count cannot be greater than the number of data points.'
            );
        }

        if ($this->iteration < 1) {
            throw new \RuntimeException(
                'Iteration count must be greater than zero.'
            );
        }
    }

    /**
     * Determine whether an array contains centroid indexes.
     *
     * @param array $centroids
     * @return bool
     */
    protected function isCentroidIndexArray($centroids)
    {
        if (empty($centroids)) {
            return false;
        }

        foreach ($centroids as $centroid) {
            if (!is_int($centroid) && !ctype_digit((string) $centroid)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get a data point by its index.
     *
     * @param mixed $index
     * @return array
     */
    protected function getDataByIndex($index)
    {
        if (!array_key_exists($index, $this->data)) {
            throw new \InvalidArgumentException(
                'Centroid data index does not exist.'
            );
        }

        return $this->data[$index];
    }

    /**
     * Validate a centroid structure.
     *
     * @param mixed $centroid
     * @return void
     */
    protected function validateCentroid($centroid)
    {
        if (!is_array($centroid)) {
            throw new \InvalidArgumentException(
                'Each centroid must be an array.'
            );
        }

        foreach ($this->attributes as $attribute) {
            if (!array_key_exists($attribute, $centroid)) {
                throw new \InvalidArgumentException(
                    'Each centroid must contain all configured attributes.'
                );
            }

            if (!is_numeric($centroid[$attribute])) {
                throw new \InvalidArgumentException(
                    'All centroid values must be numeric.'
                );
            }
        }
    }

    /**
     * Count executed iterations.
     *
     * @return int
     */
    public function countIterations()
    {
        return count($this->logs['iterations']);
    }

    /**
     * Get dataset attributes.
     *
     * @return array
     */
    public function getAttributes()
    {
        return $this->attributes;
    }

    /**
     * Get dataset.
     *
     * @return array
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * Get final centroids.
     *
     * @return array
     */
    public function getCentroid()
    {
        return $this->result;
    }

    /**
     * Get initial centroids.
     *
     * @return array
     */
    public function getInitialCentroid()
    {
        return $this->initialCentroids;
    }

    /**
     * Get cluster logs.
     *
     * @return array
     */
    public function getClusters()
    {
        return $this->logs['clusters'];
    }

    /**
     * Get logs by key.
     *
     * @param string|null $key
     * @return array|null
     */
    public function getLogs($key = null)
    {
        if ($key === null) {
            return $this->logs;
        }

        if (!array_key_exists($key, $this->logs)) {
            throw new \InvalidArgumentException(
                'Invalid log key. Available keys are: iterations, clusters, centroids.'
            );
        }

        return $this->logs[$key];
    }

    /**
     * Get all clustering results.
     *
     * @return array
     */
    public function getAllResults()
    {
        return array(
            'iteration' => $this->countIterations(),
            'converged' => $this->isDone(),
            'initial_centroids' => $this->getInitialCentroid(),
            'centroids' => $this->getCentroid(),
            'clusters' => $this->getClusters()
        );
    }

    /**
     * Get all logs.
     *
     * @return array
     */
    public function catchLogs()
    {
        return $this->logs;
    }

    /**
     * Reset the current centroids.
     *
     * This does not remove the initial centroids or result.
     *
     * @return KMeans
     */
    public function resetCentroid()
    {
        $this->centroids = array();

        return $this;
    }

    /**
     * Check whether the algorithm has converged.
     *
     * @return bool
     */
    public function isDone()
    {
        return $this->success;
    }
}