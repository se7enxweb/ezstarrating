<?php

use PHPUnit\Framework\TestCase;

/**
 * The rating is described to search engines only as a valid schema.org AggregateRating: on a class mapped to a type
 * that supports reviews, with at least one vote, and never as a microformat (hreview-aggregate with its "votes"),
 * which Google reported as "Item does not support reviews", "Missing field rating" and "Value in property votes must
 * be positive". Runs without the kernel.
 */
class StructuredDataTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once dirname( __DIR__, 2 ) . '/classes/ezsrstructureddata.php';
    }

    private function settings( array $extra = array() ): array
    {
        return $extra + array(
            'Enabled' => 'true',
            'ItemTypes' => array( 'product' => 'Product', 'song' => 'MusicRecording', 'blog_post' => 'BlogPosting', 'shop' => '' ),
            'SupportedTypes' => array( 'Product', 'MusicRecording', 'Recipe' ),
        );
    }

    public function testOffByDefaultAndWhenDisabled(): void
    {
        $this->assertNull( ezsrStructuredData::itemType( 'product', array() ) );
        $this->assertNull( ezsrStructuredData::itemType( 'product', $this->settings( array( 'Enabled' => 'false' ) ) ) );
    }

    public function testOnlyMappedClassesWithASupportedType(): void
    {
        $settings = $this->settings();
        $this->assertSame( 'Product', ezsrStructuredData::itemType( 'product', $settings ) );
        $this->assertSame( 'MusicRecording', ezsrStructuredData::itemType( 'song', $settings ) );
        $this->assertNull( ezsrStructuredData::itemType( 'article', $settings ), 'a class that is not listed' );
        $this->assertNull( ezsrStructuredData::itemType( 'blog_post', $settings ), 'BlogPosting does not support reviews' );
        $this->assertNull( ezsrStructuredData::itemType( 'shop', $settings ), 'an empty type' );
    }

    public function testTheDefaultSupportedTypesHoldNoGenericPageType(): void
    {
        $settings = $this->settings( array( 'SupportedTypes' => array() ) );
        $settings['ItemTypes'] = array( 'a' => 'WebPage', 'b' => 'Article', 'c' => 'BlogPosting', 'd' => 'Thing', 'e' => 'Recipe' );
        foreach ( array( 'a', 'b', 'c', 'd' ) as $class )
            $this->assertNull( ezsrStructuredData::itemType( $class, $settings ) );
        $this->assertSame( 'Recipe', ezsrStructuredData::itemType( 'e', $settings ) );
    }

    public function testNoVotesWritesNothing(): void
    {
        $this->assertNull( ezsrStructuredData::build( 'Product', 'Lamp', 0, 0 ) );
        $this->assertNull( ezsrStructuredData::build( 'Product', 'Lamp', 4.5, 0 ) );
        $this->assertNull( ezsrStructuredData::build( 'Product', 'Lamp', 4.5, -3 ) );
    }

    public function testAnInvalidAverageOrAMissingNameWritesNothing(): void
    {
        $this->assertNull( ezsrStructuredData::build( 'Product', 'Lamp', 0.0, 3 ), 'below worstRating' );
        $this->assertNull( ezsrStructuredData::build( 'Product', 'Lamp', 5.5, 3 ), 'above bestRating' );
        $this->assertNull( ezsrStructuredData::build( 'Product', '  ', 4, 3 ) );
        $this->assertNull( ezsrStructuredData::build( '', 'Lamp', 4, 3 ) );
    }

    public function testAValidRatingCarriesEveryRequiredField(): void
    {
        $item = ezsrStructuredData::build( 'MusicRecording', 'Song "A" <b>', '4.26', '7', 'https://example.com/song' );
        $this->assertSame( 'https://schema.org', $item['@context'] );
        $this->assertSame( 'MusicRecording', $item['@type'] );
        $this->assertSame( 'Song "A" <b>', $item['name'] );
        $this->assertSame( 'https://example.com/song', $item['url'] );
        $rating = $item['aggregateRating'];
        $this->assertSame( 'AggregateRating', $rating['@type'] );
        $this->assertSame( 4.3, $rating['ratingValue'] );
        $this->assertSame( 7, $rating['ratingCount'] );
        $this->assertSame( 5, $rating['bestRating'] );
        $this->assertSame( 1, $rating['worstRating'] );
        $this->assertArrayNotHasKey( 'votes', $rating );
    }

    public function testARelativeUrlIsLeftOut(): void
    {
        $item = ezsrStructuredData::build( 'Product', 'Lamp', 4, 2, '/lamp' );
        $this->assertArrayNotHasKey( 'url', $item );
    }

    public function testTheJsonCannotCloseItsScriptElement(): void
    {
        $json = ezsrStructuredData::encode( ezsrStructuredData::build( 'Product', '</script><script>alert(1)</script> & co', 4, 2 ) );
        $this->assertStringNotContainsString( '<', $json );
        $this->assertStringNotContainsString( '>', $json );
        $this->assertStringNotContainsString( '&', $json );
        $decoded = json_decode( $json, true );
        $this->assertSame( '</script><script>alert(1)</script> & co', $decoded['name'] );
        $this->assertSame( 4.0, $decoded['aggregateRating']['ratingValue'] );
    }

    public function testTheViewTemplateHasNoMicroformatAndUsesTheOperator(): void
    {
        $source = file_get_contents( dirname( __DIR__, 2 ) . '/design/standard/templates/content/datatype/view/ezsrrating.tpl' );
        foreach ( array( 'hreview', 'class="item', 'class="fn', 'class="rating', 'class="votes', '"average ', 'data-vocabulary', 'itemprop', 'itemscope' ) as $marker )
            $this->assertStringNotContainsString( $marker, $source, $marker );
        $this->assertStringContainsString( 'ezsr_structured_data( $attribute )', $source );
        $this->assertStringContainsString( '<script type="application/ld+json">', $source );
        // the ids the rating scripts update stay
        foreach ( array( 'ezsr_average_', 'ezsr_total_', 'ezsr_rating_percent_' ) as $id )
            $this->assertStringContainsString( $id, $source );
    }

    public function testTheShippedSettingsAreOff(): void
    {
        $ini = file_get_contents( dirname( __DIR__, 2 ) . '/settings/ezstarrating.ini' );
        $this->assertMatchesRegularExpression( '/^\[StructuredData\]$/m', $ini );
        $this->assertMatchesRegularExpression( '/^Enabled=false$/m', $ini );
        $this->assertDoesNotMatchRegularExpression( '/^ItemTypes\[[a-z_0-9]+\]=/m', $ini );
        foreach ( array( 'WebPage', 'Article', 'BlogPosting', 'Thing' ) as $generic )
            $this->assertDoesNotMatchRegularExpression( '/^SupportedTypes\[\]=' . $generic . '$/m', $ini );
    }
}
