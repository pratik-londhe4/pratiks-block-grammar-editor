<?php
/**
 * Abilities API unit tests.
 *
 * @package PratikLondhe\PratiksBlockGrammarEditor\Tests\Unit
 */

namespace PratikLondhe\PratiksBlockGrammarEditor\Tests\Unit;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PratikLondhe\PratiksBlockGrammarEditor\Abilities;

/**
 * Tests Abilities API category and ability execution.
 */
class AbilitiesTest extends TestCase {

	public function test_register_hooks(): void {
		$abilities = new Abilities();

		Actions\expectAdded( 'wp_abilities_api_categories_init' )->once();
		Actions\expectAdded( 'wp_abilities_api_init' )->once();

		$abilities->register();
	}

	public function test_execute_parse_grammar(): void {
		$abilities = new Abilities();

		Functions\when( 'parse_blocks' )->alias(
			function ( $grammar ) {
				return array(
					array(
						'blockName'    => 'core/paragraph',
						'attrs'        => array( 'fontSize' => 'small' ),
						'innerBlocks'  => array(),
						'innerHTML'    => '<p>Hello world</p>',
						'innerContent' => array( '<p>Hello world</p>' ),
					),
				);
			}
		);

		$result = $abilities->execute_parse_grammar(
			array(
				'grammar' => '<!-- wp:paragraph {"fontSize":"small"} --><p>Hello world</p><!-- /wp:paragraph -->',
			)
		);

		$this->assertSame( 1, $result['count'] );
		$this->assertSame( 'core/paragraph', $result['blocks'][0]['blockName'] );
	}

	public function test_execute_validate_grammar_valid(): void {
		$abilities = new Abilities();

		Functions\when( 'parse_blocks' )->alias(
			function ( $grammar ) {
				return array(
					array(
						'blockName' => 'core/heading',
					),
				);
			}
		);

		$result = $abilities->execute_validate_grammar(
			array(
				'grammar' => '<!-- wp:heading --><h2>Title</h2><!-- /wp:heading -->',
			)
		);

		$this->assertTrue( $result['is_valid'] );
		$this->assertSame( 1, $result['block_count'] );
	}

	public function test_execute_validate_grammar_empty(): void {
		$abilities = new Abilities();

		$result = $abilities->execute_validate_grammar(
			array(
				'grammar' => '   ',
			)
		);

		$this->assertFalse( $result['is_valid'] );
		$this->assertSame( 0, $result['block_count'] );
	}

	public function test_execute_validate_grammar_invalid_marker(): void {
		$abilities = new Abilities();

		$result = $abilities->execute_validate_grammar(
			array(
				'grammar' => '<p>Plain HTML without block comment</p>',
			)
		);

		$this->assertFalse( $result['is_valid'] );
		$this->assertSame( 0, $result['block_count'] );
	}

	public function test_check_permission_allowlists_option_capability_and_rejects_empty_filter(): void {
		$abilities = new Abilities();

		update_option(
			'pratiks_block_grammar_editor_settings',
			array(
				'required_capability' => 'some_invalid_cap',
			)
		);

		Functions\expect( 'apply_filters' )
			->once()
			->with( 'pratiks_block_grammar_editor_capability', 'edit_posts' )
			->andReturn( 'edit_posts' );
		Functions\expect( 'current_user_can' )
			->once()
			->with( 'edit_posts' )
			->andReturn( true );

		$this->assertTrue( $abilities->check_permission() );
	}

	public function test_check_permission_returns_false_when_filter_returns_empty_or_non_string(): void {
		$abilities = new Abilities();

		Functions\expect( 'apply_filters' )
			->once()
			->with( 'pratiks_block_grammar_editor_capability', 'edit_posts' )
			->andReturn( '' );
		Functions\expect( 'current_user_can' )->never();

		$this->assertFalse( $abilities->check_permission() );
	}

	public function test_register_abilities_uses_boolean_annotation_map(): void {
		$abilities  = new Abilities();
		$registered = array();

		Functions\when( 'wp_register_ability' )->alias(
			function ( $name, $args ) use ( &$registered ) {
				$registered[ $name ] = $args;
			}
		);

		$abilities->register_abilities();

		$this->assertCount( 2, $registered );
		foreach ( $registered as $args ) {
			$this->assertSame(
				array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
				$args['meta']['annotations']
			);
		}
	}
}
