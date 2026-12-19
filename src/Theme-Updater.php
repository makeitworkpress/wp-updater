<?php
/**
 * This class is responsible for updating themes
 */
namespace MakeitWorkPress\WP_Updater;
use MakeitWorkPress\WP_Updater\Updater as Updater;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Theme_Updater extends Updater {
    
    /**
     * Contains the information regarding the theme
     * 
     * @var object
     * @access protected
     */
    protected $theme;
    
    /**
     * Initializes the theme updater
     *
     * @param array $params The configuration parameters.
     */
    protected function initialize(): void {
        
        $this->theme    = wp_get_theme( $this->get_theme_folder() );

        if( ! $this->theme->exists() ) {
            $this->slug = null;
            return;
        }

        /**
         * The stylesheet is the directory name of the theme within wp-content/themes and is also
         * the key WordPress uses within the update transient, so it is used as the slug as well.
         */
        $this->folder   = $this->theme->get_stylesheet();
        $this->slug     = $this->folder;
        $this->version  = $this->theme->version;  // Current version of the theme
        
    }

    /**
     * Determines the folder of the theme to update. This is the theme given in the configurations, or the child theme
     * if the updater is added from a file within the active child theme. Otherwise, it is the (parent) template.
     *
     * @return string The folder of the theme within wp-content/themes
     */
    private function get_theme_folder(): string {

        if( ! empty($this->config['theme']) && is_string($this->config['theme']) ) {
            return sanitize_file_name( $this->config['theme'] );
        }

        $template   = get_template();
        $stylesheet = get_stylesheet();

        if( $stylesheet === $template ) {
            return $template;
        }

        // The file that called Boot::add
        $called     = '';

        foreach( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 8 ) as $frame ) {
            if( isset($frame['function'], $frame['class'], $frame['file']) && $frame['function'] === 'add' && $frame['class'] === Boot::class ) {
                $called = wp_normalize_path( $frame['file'] );
                break;
            }
        }

        $child      = trailingslashit( wp_normalize_path(get_stylesheet_directory()) );

        return $called && strpos( $called, $child ) === 0 ? $stylesheet : $template;

    }
    
}