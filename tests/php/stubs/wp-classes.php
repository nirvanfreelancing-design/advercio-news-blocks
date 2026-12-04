<?php
/**
 * Minimal stand-ins for WordPress classes used in type hints (unit tests only).
 *
 * @package Advercio\NewsBlocks
 */

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound, PEAR.NamingConventions.ValidClassName.Invalid

if ( ! class_exists( 'WP_Post' ) ) {
	/**
	 * Post stand-in.
	 */
	class WP_Post {
		/**
		 * Post fields.
		 *
		 * @param array<string, mixed> $fields Fields.
		 */
		public function __construct( array $fields = array() ) {
			foreach ( $fields as $key => $value ) {
				$this->$key = $value;
			}
		}

		/** @var int */
		public $ID = 0;

		/** @var string */
		public $post_type = 'post';

		/** @var string */
		public $post_status = 'publish';
	}
}

if ( ! class_exists( 'WP_Term' ) ) {
	/**
	 * Term stand-in.
	 */
	class WP_Term {
		/** @var int */
		public $term_id = 0;

		/** @var string */
		public $name = '';
	}
}
