<?php
/**
 * Plugin Name: Inline Styles to File for WordPress
 * Description: Captures all wp_add_inline_style() output and saves it to a physical CSS file
 * Version: 1.0.0
 * Author: Sully Syed
 * Author URI: https://yllus.com/
 * License: GPL v2 or later
 */

if (!defined('ABSPATH')) {
    exit;
}

class Inline_Styles_To_File {
    
    private $inline_styles = array();
    private $css_file_path;
    private $css_file_url;
    
    public function __construct() {
        $upload_dir = wp_upload_dir();
        $this->css_file_path = $upload_dir['basedir'] . '/inline-styles.css';
        $this->css_file_url = $upload_dir['baseurl'] . '/inline-styles.css';
        
        add_action('wp_print_styles', array($this, 'capture_inline_styles'), 999);
        add_action('wp_footer', array($this, 'output_css_file'), 1);
    }
    
    public function capture_inline_styles() {
        global $wp_styles;
        
        if (!isset($wp_styles->registered)) {
            return;
        }
        
        foreach ($wp_styles->registered as $handle => $style) {
            if (!empty($style->extra['after'])) {
                $this->inline_styles[$handle] = '';
                foreach ($style->extra['after'] as $inline_css) {
                    $this->inline_styles[$handle] .= $inline_css;
                }
                $wp_styles->registered[$handle]->extra['after'] = array();
            }
        }
    }
    
    public function output_css_file() {
        if (empty($this->inline_styles)) {
            return;
        }
        
        $css_content = "/* Generated: " . date('Y-m-d H:i:s') . " */\n\n";
        
        foreach ($this->inline_styles as $handle => $css) {
            $css_content .= "/* {$handle} */\n{$css}\n\n";
        }
        
        file_put_contents($this->css_file_path, $css_content);
        
        $version = filemtime($this->css_file_path);
        echo '<link rel="stylesheet" href="' . esc_url($this->css_file_url) . '?ver=' . $version . '" media="all" />' . "\n";
    }
}

new Inline_Styles_To_File();
