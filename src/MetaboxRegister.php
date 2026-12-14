<?php

namespace P4\MasterTheme;

/**
 * Class MetaboxRegister
 */
class MetaboxRegister
{
    /**
     * MetaboxRegister constructor.
     */
    public function __construct()
    {
        $this->hooks();
    }

    /**
     * Class hooks.
     */
    private function hooks(): void
    {
        add_action('cmb2_init', [ $this, 'register_meta_box_post' ]);
    }

    /**
     * Register Post meta box.
     */
    public function register_meta_box_post(): void
    {

        $p4_post = new_cmb2_box(
            [
                'id' => 'p4_metabox_post',
                'title' => __('Post Articles Element Fields', 'planet4-master-theme-backend'),
                'object_types' => [ 'post' ],
            ]
        );

        $p4_post->add_field(
            [
                'name' => __('Include Related Posts', 'planet4-master-theme-backend'),
                'id' => 'include_articles',
                'type' => 'select',
                'options' => [
                    'yes' => 'Yes',
                    'no' => 'No',
                ],
            ]
        );
    }
}
