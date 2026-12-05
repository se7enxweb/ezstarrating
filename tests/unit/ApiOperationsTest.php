<?php

use PHPUnit\Framework\TestCase;

/**
 * The feature set ratings (classes/api/ezsrapioperations.php): two operations ratings.summary and ratings.rate, public,
 * on GET and POST of /objects/{objectId}; every schema is named Ratings* and every $ref names one of them; the rating
 * is 1 to 5; an average is shown with one decimal and rounded to half stars as the stars show it. Runs without the
 * kernel: the interface is stood in for when it is missing.
 */
class ApiOperationsTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if ( !interface_exists( 'expApiOperationProvider' ) )
            eval( 'interface expApiOperationProvider {}' );
        require_once dirname( __DIR__, 2 ) . '/classes/api/ezsrapioperations.php';
    }

    public function testTheOperations(): void
    {
        $provider = new ezsrApiOperations();
        $this->assertSame( 'ratings', $provider->set() );
        $operations = $provider->operations();
        $this->assertSame( array( 'ratings.summary', 'ratings.rate' ), array_column( $operations, 'id' ) );
        $this->assertSame( array( array( 'GET', '/objects/{objectId}' ), array( 'POST', '/objects/{objectId}' ) ), array_column( $operations, 'http' ) );
        foreach ( $operations as $operation )
        {
            $this->assertSame( 'public', $operation['policy'], $operation['id'] );
            $this->assertTrue( is_callable( $operation['handler'] ), $operation['id'] );
            $this->assertContains( 'objectId', $operation['input']['required'] );
        }
        $this->assertSame( 'mutation', $operations[1]['kind'] );
        $this->assertSame( array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 5 ), $operations[1]['input']['properties']['rating'] );
    }

    public function testTheSchemasAndReferences(): void
    {
        $provider = new ezsrApiOperations();
        $schemas = $provider->schemas();
        foreach ( array_keys( $schemas ) as $name )
            $this->assertStringStartsWith( 'Ratings', $name );
        $json = json_encode( array( $schemas, $provider->operations() ) );
        preg_match_all( '~#/components/schemas/([A-Za-z]+)~', $json, $refs );
        foreach ( array_unique( $refs[1] ) as $ref )
            $this->assertArrayHasKey( $ref, $schemas, $ref );
        foreach ( $schemas as $name => $schema )
            $this->assertSame( array_keys( $schema['properties'] ), $schema['required'], $name . ': every property is answered' );
    }

    public function testTheShapeOfARating(): void
    {
        $this->assertSame( array( 'attributeId' => 7, 'identifier' => 'stars', 'count' => 3, 'average' => 3.7, 'rounded' => 3.5, 'disabled' => false, 'rated' => true ),
                           ezsrApiOperations::shape( '7', 'stars', '3', '3.6667', 0, 1 ) );
        $this->assertSame( 4.0, ezsrApiOperations::shape( 1, 'x', 1, 3.75, 0, 0 )['rounded'] );
        $this->assertSame( 0, ezsrApiOperations::shape( 1, 'x', 0, 0, 1, 0 )['count'] );
    }
}
