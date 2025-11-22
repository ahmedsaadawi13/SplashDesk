<?php
// FILE: /app/core/View.php

/**
 * SplashDesk - View Helper
 *
 * Provides helper functions for views
 *
 * @package SplashDesk
 * @version 1.0.0
 */

class View {

    /**
     * Escape HTML output
     *
     * @param string $string
     * @return string
     */
    public static function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Format date
     *
     * @param string $date
     * @param string $format
     * @return string
     */
    public static function formatDate($date, $format = 'Y-m-d H:i:s') {
        if (!$date) return '';
        $timestamp = strtotime($date);
        return date($format, $timestamp);
    }

    /**
     * Format relative time (e.g., "2 hours ago")
     *
     * @param string $date
     * @return string
     */
    public static function timeAgo($date) {
        if (!$date) return '';

        $timestamp = strtotime($date);
        $diff = time() - $timestamp;

        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' ' . ($mins == 1 ? 'minute' : 'minutes') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' ' . ($hours == 1 ? 'hour' : 'hours') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' ' . ($days == 1 ? 'day' : 'days') . ' ago';
        } else {
            return date('M j, Y', $timestamp);
        }
    }

    /**
     * Get asset URL
     *
     * @param string $path
     * @return string
     */
    public static function asset($path) {
        return '/' . ltrim($path, '/');
    }

    /**
     * Generate URL
     *
     * @param string $path
     * @return string
     */
    public static function url($path) {
        return '/' . ltrim($path, '/');
    }
}
