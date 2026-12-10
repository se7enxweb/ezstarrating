<?php
/**
 * The structured data of a star rating: a schema.org AggregateRating as JSON-LD, for the search engines' review
 * snippets.
 *
 * Google shows a review snippet only for an item of a type that supports reviews, and refuses the whole item when the
 * rating has no votes ("Value in property votes must be positive", "Missing field rating", "Item does not support
 * reviews"). So the rating is described only when all of these hold:
 *
 * - ezstarrating.ini [StructuredData] Enabled=true;
 * - the content class of the object has an item type in [StructuredData] ItemTypes[<class identifier>]=<type>;
 * - that type is one of [StructuredData] SupportedTypes[] (the types Google supports reviews for);
 * - the rating has at least one vote and an average between WorstRating and BestRating.
 *
 * Otherwise nothing is written and the star widget stays a plain widget without any markup a search engine reads.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
class ezsrStructuredData
{
    /** The item types Google shows review snippets for (with their subtypes), used when the INI lists none. */
    const DEFAULT_SUPPORTED_TYPES = array(
        'Book', 'Course', 'CreativeWorkSeason', 'CreativeWorkSeries', 'Episode', 'Event', 'Game', 'LocalBusiness',
        'MediaObject', 'AudioObject', 'ImageObject', 'VideoObject', 'Movie', 'MusicPlaylist', 'MusicAlbum', 'MusicRecording',
        'Organization', 'Product', 'Recipe', 'SoftwareApplication', 'MobileApplication', 'WebApplication',
        'VideoGame', 'TVSeries', 'TVSeason', 'TVEpisode', 'BookSeries', 'MovieSeries'
    );

    /**
     * The schema.org type the objects of a class are described as, or null when the rating of that class is not
     * described.
     *
     * @param string $classIdentifier the content class identifier
     * @param array $settings the [StructuredData] group: Enabled, ItemTypes (class identifier => type), SupportedTypes
     */
    public static function itemType( $classIdentifier, array $settings )
    {
        if ( !isset( $settings['Enabled'] ) || strtolower( trim( (string)$settings['Enabled'] ) ) !== 'true' )
            return null;
        $types = isset( $settings['ItemTypes'] ) && is_array( $settings['ItemTypes'] ) ? $settings['ItemTypes'] : array();
        if ( !isset( $types[$classIdentifier] ) )
            return null;
        $type = trim( (string)$types[$classIdentifier] );
        $supported = isset( $settings['SupportedTypes'] ) && is_array( $settings['SupportedTypes'] ) && $settings['SupportedTypes']
            ? array_values( array_filter( array_map( 'trim', $settings['SupportedTypes'] ) ) )
            : self::DEFAULT_SUPPORTED_TYPES;
        return in_array( $type, $supported, true ) ? $type : null;
    }

    /**
     * The JSON-LD item with its AggregateRating, or null when there is nothing valid to describe.
     *
     * @param string $type a schema.org type (see itemType())
     * @param string $name the name of the rated item
     * @param float|int|string $average the average rating
     * @param int|string $count the number of votes
     * @param string|null $url the address of the rated item, when known
     */
    public static function build( $type, $name, $average, $count, $url = null, $bestRating = 5, $worstRating = 1 )
    {
        $type = trim( (string)$type );
        $name = trim( (string)$name );
        $count = (int)$count;
        $average = round( (float)$average, 1 );
        $bestRating = (int)$bestRating;
        $worstRating = (int)$worstRating;
        if ( $type === '' || $name === '' || $count < 1 || $bestRating <= $worstRating )
            return null;
        if ( $average < $worstRating || $average > $bestRating )
            return null;

        $item = array( '@context' => 'https://schema.org', '@type' => $type, 'name' => $name );
        if ( $url !== null && preg_match( '#^https?://#i', (string)$url ) )
            $item['url'] = (string)$url;
        $item['aggregateRating'] = array(
            '@type' => 'AggregateRating',
            'ratingValue' => $average,
            'ratingCount' => $count,
            'bestRating' => $bestRating,
            'worstRating' => $worstRating,
        );
        return $item;
    }

    /**
     * The item as JSON that is safe inside a <script type="application/ld+json"> element.
     */
    public static function encode( array $item )
    {
        $json = json_encode( $item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRESERVE_ZERO_FRACTION );
        return $json === false ? '' : $json;
    }

    /**
     * The JSON-LD of an ezsrrating content object attribute, or an empty string. Used by the template operator
     * ezsr_structured_data.
     *
     * @param eZContentObjectAttribute $attribute
     */
    public static function forAttribute( $attribute )
    {
        if ( !is_object( $attribute ) || $attribute->attribute( 'data_type_string' ) !== 'ezsrrating' )
            return '';
        $ini = eZINI::instance( 'ezstarrating.ini' );
        if ( !$ini->hasGroup( 'StructuredData' ) )
            return '';
        $settings = $ini->group( 'StructuredData' );
        $object = $attribute->attribute( 'object' );
        if ( !$object )
            return '';
        $type = self::itemType( $object->attribute( 'class_identifier' ), $settings );
        if ( $type === null )
            return '';
        $rating = $attribute->attribute( 'content' );
        if ( !is_object( $rating ) )
            return '';

        $url = null;
        $node = $object->attribute( 'main_node' );
        if ( $node )
        {
            $url = $node->attribute( 'url_alias' );
            eZURI::transformURI( $url, false, 'full' );
        }
        $item = self::build(
            $type,
            $object->attribute( 'name' ),
            $rating->attribute( 'rating_average' ),
            $rating->attribute( 'rating_count' ),
            $url
        );
        return $item === null ? '' : self::encode( $item );
    }
}
