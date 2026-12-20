<?php
/**
 * Address lookup parsing and matching.
 */

use Grepic\Gov\Lookup\Lookup;
use PHPUnit\Framework\TestCase;

final class LookupTest extends TestCase {

	public function test_street_names_are_normalized(): void {
		$this->assertSame( 'n main st', Lookup::street( 'North Main Street' ) );
		$this->assertSame( 'n main st', Lookup::street( 'N. Main St.' ) );
		$this->assertSame( 'martin luther king jr blvd', Lookup::street( 'Martin Luther King Jr. Boulevard' ) );
	}

	public function test_address_is_split(): void {
		$this->assertSame( array( 120, 'elm ave' ), Lookup::address( '120 Elm Avenue, Riverton, OH 45000' ) );
		$this->assertSame( array( 7, 'oak dr' ), Lookup::address( '7B Oak Drive Apt 3' ) );
		$this->assertNull( Lookup::address( 'Elm Avenue' ) );
		$this->assertNull( Lookup::address( '' ) );
	}

	public function test_ranges_and_sides(): void {
		$ranges = Lookup::ranges( "Main Street 100-499 even\nElm Avenue\n\nOak Dr 1-99 odd" );
		$this->assertCount( 3, $ranges );
		$this->assertTrue( Lookup::matches( 120, 'main st', $ranges ) );
		$this->assertFalse( Lookup::matches( 121, 'main st', $ranges ) );
		$this->assertFalse( Lookup::matches( 500, 'main st', $ranges ) );
		$this->assertTrue( Lookup::matches( 99999, 'elm ave', $ranges ) );
		$this->assertTrue( Lookup::matches( 5, 'oak dr', $ranges ) );
		$this->assertFalse( Lookup::matches( 6, 'oak dr', $ranges ) );
		$this->assertFalse( Lookup::matches( 5, 'pine st', $ranges ) );
	}
}
