<?php

/**
 * Main Plugin Class
 *
 * Orchestrates the initialization of all plugin components.
 *
 * @package EmployeeEvaluationPortal
 */

namespace EEP\Classes;

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Main
{
    private static $instance = null;

    private function __construct()
    {
        $this->initialize_components();
    }

    public static function get_instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function initialize_components()
    {
        new Files_CPT();
        new Capabilities();
        new Stores_CPT();
        new Evaluation_CPT();
        new User_Meta_Fields();
        new Questions_CPT();
    }
}
