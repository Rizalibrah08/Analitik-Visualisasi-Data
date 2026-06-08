<?php

namespace App\Services;

class DecisionTreeService
{
    private $maxDepth;
    private $minSamplesSplit;

    public function __construct($maxDepth = 5, $minSamplesSplit = 2)
    {
        $this->maxDepth = $maxDepth;
        $this->minSamplesSplit = $minSamplesSplit;
    }

    public function buildTree($data, $features, $depth = 0)
    {
        $labels = array_column($data, 'tepat_waktu');
        $uniqueLabels = array_unique($labels);

        // If all instances belong to the same class
        if (count($uniqueLabels) === 1) {
            return $this->createLeafNode($labels);
        }

        // If no more features or max depth reached or too few samples
        if (empty($features) || $depth >= $this->maxDepth || count($data) < $this->minSamplesSplit) {
            return $this->createLeafNode($labels);
        }

        $bestSplit = $this->findBestSplit($data, $features);

        if (!$bestSplit || $bestSplit['gain'] == 0) {
            return $this->createLeafNode($labels);
        }

        $leftTree = $this->buildTree($bestSplit['left_data'], $features, $depth + 1);
        $rightTree = $this->buildTree($bestSplit['right_data'], $features, $depth + 1);

        return [
            'type' => 'node',
            'feature' => $bestSplit['feature'],
            'threshold' => $bestSplit['threshold'],
            'is_categorical' => $bestSplit['is_categorical'],
            'left' => $leftTree,
            'right' => $rightTree
        ];
    }

    private function createLeafNode($labels)
    {
        $counts = array_count_values($labels);
        arsort($counts);
        $majority = array_key_first($counts);
        
        return [
            'type' => 'leaf',
            'prediction' => $majority,
            'samples' => count($labels),
            'confidence' => $counts[$majority] / count($labels)
        ];
    }

    private function findBestSplit($data, $features)
    {
        $bestGain = -1;
        $bestSplit = null;
        $currentEntropy = $this->calculateEntropy($data);

        foreach ($features as $featureInfo) {
            $feature = $featureInfo['name'];
            $isCategorical = $featureInfo['is_categorical'];

            $values = array_column($data, $feature);
            $uniqueValues = array_unique($values);

            if ($isCategorical) {
                foreach ($uniqueValues as $val) {
                    $leftData = [];
                    $rightData = [];
                    foreach ($data as $row) {
                        if ($row[$feature] == $val) {
                            $leftData[] = $row;
                        } else {
                            $rightData[] = $row;
                        }
                    }

                    if (empty($leftData) || empty($rightData)) continue;

                    $gain = $this->calculateInformationGain($currentEntropy, $leftData, $rightData);

                    if ($gain > $bestGain) {
                        $bestGain = $gain;
                        $bestSplit = [
                            'feature' => $feature,
                            'is_categorical' => true,
                            'threshold' => $val,
                            'left_data' => $leftData,
                            'right_data' => $rightData,
                            'gain' => $gain
                        ];
                    }
                }
            } else {
                sort($uniqueValues);
                for ($i = 0; $i < count($uniqueValues) - 1; $i++) {
                    $threshold = ($uniqueValues[$i] + $uniqueValues[$i+1]) / 2;
                    $leftData = [];
                    $rightData = [];
                    foreach ($data as $row) {
                        if ($row[$feature] <= $threshold) {
                            $leftData[] = $row;
                        } else {
                            $rightData[] = $row;
                        }
                    }

                    if (empty($leftData) || empty($rightData)) continue;

                    $gain = $this->calculateInformationGain($currentEntropy, $leftData, $rightData);

                    if ($gain > $bestGain) {
                        $bestGain = $gain;
                        $bestSplit = [
                            'feature' => $feature,
                            'is_categorical' => false,
                            'threshold' => $threshold,
                            'left_data' => $leftData,
                            'right_data' => $rightData,
                            'gain' => $gain
                        ];
                    }
                }
            }
        }

        return $bestSplit;
    }

    private function calculateEntropy($data)
    {
        $labels = array_column($data, 'tepat_waktu');
        $counts = array_count_values($labels);
        $total = count($labels);
        $entropy = 0;

        foreach ($counts as $count) {
            $p = $count / $total;
            $entropy -= $p * log($p, 2);
        }

        return $entropy;
    }

    private function calculateInformationGain($parentEntropy, $leftData, $rightData)
    {
        $totalWeight = count($leftData) + count($rightData);
        $pLeft = count($leftData) / $totalWeight;
        $pRight = count($rightData) / $totalWeight;

        $childEntropy = ($pLeft * $this->calculateEntropy($leftData)) + ($pRight * $this->calculateEntropy($rightData));

        return $parentEntropy - $childEntropy;
    }

    public function predict($tree, $input)
    {
        if ($tree['type'] === 'leaf') {
            return $tree;
        }

        $feature = $tree['feature'];
        $val = $input[$feature];

        if ($tree['is_categorical']) {
            if ($val == $tree['threshold']) {
                return $this->predict($tree['left'], $input);
            } else {
                return $this->predict($tree['right'], $input);
            }
        } else {
            if ($val <= $tree['threshold']) {
                return $this->predict($tree['left'], $input);
            } else {
                return $this->predict($tree['right'], $input);
            }
        }
    }
}
