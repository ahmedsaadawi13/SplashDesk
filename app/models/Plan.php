<?php
// FILE: /app/models/Plan.php

/**
 * SplashDesk - Plan Model
 *
 * Manages subscription plans
 *
 * @package SplashDesk
 * @version 1.0.0
 */

require_once __DIR__ . '/../core/Model.php';

class Plan extends Model {

    protected $table = 'plans';
    protected $hasTenant = false;

    /**
     * Get active plans
     *
     * @return array
     */
    public function getActive() {
        return $this->findAll(null, ['status' => 'active'], 'price ASC');
    }

    /**
     * Get plan features as array
     *
     * @param array $plan
     * @return array
     */
    public static function getFeatures($plan) {
        if (!$plan || !$plan['features']) {
            return [];
        }

        return explode(', ', $plan['features']);
    }
}
