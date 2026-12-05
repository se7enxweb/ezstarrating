<?php
/**
 * The feature set ratings (doc/ratings-api.md) of the Exponential API contract: the star ratings of eZ Star Rating for
 * front ends.
 *
 *   GET  /api/content/v1/ratings/objects/{objectId}   ratingsSummary  the rating attributes of an object: count,
 *                                                                     average, rounded average, rated by the requester
 *   POST /api/content/v1/ratings/objects/{objectId}   ratingsRate     rates one of them (1 to 5); a second rating of
 *                                                                     the same user or session changes the first
 *
 * The rules are those of ezstarrating::rate (ezsrServerFunctions::rateAttribute()): a rating attribute whose rating is
 * not switched off, of an object the requester may read. An anonymous request rates only while site.ini
 * [eZStarRating] AllowAnonymousRating is not disabled. Public, as the stars on the site.
 *
 * Only on an Exponential kernel with the operation catalogue (the interface expApiOperationProvider, 6.0.15 and
 * later); elsewhere this file defines nothing. Registered by settings/rest.ini.append.php, off until a siteaccess
 * switches the set on (rest.ini [ApiOperationSettings] EnabledSetList[]=ratings).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ezstarrating
 */

if ( interface_exists( 'expApiOperationProvider' ) )
{

class ezsrApiOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'ratings';
    }

    public function description()
    {
        return 'The star ratings of eZ Star Rating: the ratings of an object and rating it.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'ezsrRatingObject' ) && class_exists( 'ezsrServerFunctions' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        return array(
            'RatingsAttribute' => array(
                'type' => 'object', 'required' => array( 'attributeId', 'identifier', 'count', 'average', 'rounded', 'disabled', 'rated' ),
                'properties' => array(
                    'attributeId' => $int,
                    'identifier' => array( 'type' => 'string', 'description' => 'The attribute identifier of the class.' ),
                    'count' => $int,
                    'average' => array( 'type' => 'number', 'description' => 'The average, one decimal.' ),
                    'rounded' => array( 'type' => 'number', 'description' => 'The average rounded to half stars, as the stars show it.' ),
                    'disabled' => array( 'type' => 'boolean', 'description' => 'Rating is switched off for this attribute.' ),
                    'rated' => array( 'type' => 'boolean', 'description' => 'The requester (user or session) has rated it.' ),
                ),
            ),
            'RatingsSummary' => array(
                'type' => 'object', 'required' => array( 'objectId', 'count', 'average', 'attributes' ),
                'properties' => array(
                    'objectId' => $int,
                    'count' => array( 'type' => 'integer', 'description' => 'The ratings of all rating attributes.' ),
                    'average' => array( 'type' => 'number', 'description' => 'The average of the attributes\' averages, one decimal.' ),
                    'attributes' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/RatingsAttribute' ) ),
                ),
            ),
            'RatingsRateResult' => array(
                'type' => 'object', 'required' => array( 'rated', 'alreadyRated', 'attribute' ),
                'properties' => array(
                    'rated' => array( 'type' => 'boolean', 'description' => 'The rating was stored (a first one, or a change of the earlier one).' ),
                    'alreadyRated' => array( 'type' => 'boolean', 'description' => 'The requester had rated before.' ),
                    'attribute' => array( '$ref' => '#/components/schemas/RatingsAttribute' ),
                ),
            ),
        );
    }

    public function operations()
    {
        $objectId = array( 'type' => 'integer', 'minimum' => 1 );
        return array(
            array( 'id' => 'ratings.summary', 'http' => array( 'GET', '/objects/{objectId}' ),
                   'summary' => 'The rating attributes of an object: count, average, rounded average, and whether the requester rated.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'objectId' ),
                                     'properties' => array( 'objectId' => $objectId ) ),
                   'output' => array( '$ref' => '#/components/schemas/RatingsSummary' ), 'policy' => 'public',
                   'handler' => array( __CLASS__, 'summary' ) ),
            array( 'id' => 'ratings.rate', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}' ),
                   'summary' => 'Rates a rating attribute of an object, 1 to 5; a second rating of the same user or session changes the first.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'objectId', 'rating' ),
                                     'properties' => array( 'objectId' => $objectId,
                                                            'rating' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 5 ),
                                                            'attribute' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]{1,50}$',
                                                                                  'description' => 'The attribute identifier; default: the object\'s first rating attribute.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/RatingsRateResult' ), 'policy' => 'public', 'scope' => 'edit',
                   'handler' => array( __CLASS__, 'rate' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * An attribute's rating as the contract shows it (pure).
     *
     * @param int $attributeId
     * @param string $identifier
     * @param int $count
     * @param float $average
     * @param bool $disabled
     * @param bool $rated
     * @return array
     */
    public static function shape( $attributeId, $identifier, $count, $average, $disabled, $rated )
    {
        $average = (float)$average;
        return array( 'attributeId' => (int)$attributeId, 'identifier' => (string)$identifier, 'count' => (int)$count,
                      'average' => round( $average, 1 ), 'rounded' => (float)( intval( $average * 2 + 0.5 ) / 2 ),
                      'disabled' => (bool)$disabled, 'rated' => (bool)$rated );
    }

    // ------------------------------------------------------------------ handlers

    /**
     * @return eZContentObject an object the requester may read; 404 otherwise, as for an unknown one
     */
    protected static function readableObject( $objectId )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        if ( !$object instanceof eZContentObject || !$object->attribute( 'can_read' ) )
            throw new expApiProblem( 404, 'There is no object ' . (int)$objectId . ' you may read.' );
        return $object;
    }

    /**
     * @return eZContentObjectAttribute[] identifier => the rating attributes of the object's current version
     */
    protected static function ratingAttributes( eZContentObject $object )
    {
        $attributes = array();
        foreach ( (array)$object->attribute( 'data_map' ) as $identifier => $attribute )
            if ( $attribute->attribute( 'data_type_string' ) === ezsrRatingType::DATA_TYPE_STRING )
                $attributes[(string)$identifier] = $attribute;
        return $attributes;
    }

    /**
     * @return array the attribute's rating now
     */
    protected static function attributeShape( eZContentObjectAttribute $attribute )
    {
        $rating = ezsrRatingObject::fetchByObjectId( (int)$attribute->attribute( 'contentobject_id' ), (int)$attribute->attribute( 'id' ) );
        return self::shape( $attribute->attribute( 'id' ), $attribute->attribute( 'contentclass_attribute_identifier' ),
                            $rating ? $rating->attribute( 'rating_count' ) : 0, $rating ? $rating->attribute( 'rating_average' ) : 0,
                            $attribute->attribute( 'data_int' ), $rating ? $rating->currentUserHasRated() : false );
    }

    public static function summary( array $input, expApiOperationCall $call )
    {
        $object = self::readableObject( $input['objectId'] );
        $attributes = array();
        $count = 0;
        $sum = 0.0;
        foreach ( self::ratingAttributes( $object ) as $attribute )
        {
            $shape = self::attributeShape( $attribute );
            $attributes[] = $shape;
            $count += $shape['count'];
            $sum += $shape['average'];
        }
        $call->addTags( array( 'o' . (int)$object->attribute( 'id' ) ) );
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'count' => $count,
                      'average' => $attributes ? round( $sum / count( $attributes ), 1 ) : 0, 'attributes' => $attributes );
    }

    public static function rate( array $input, expApiOperationCall $call )
    {
        if ( $call->user->isAnonymous() && eZINI::instance()->variable( 'eZStarRating', 'AllowAnonymousRating' ) === 'disabled' )
            throw new expApiProblem( 401, 'Sign in to rate: site.ini [eZStarRating] AllowAnonymousRating is disabled.', 'unauthorized' );
        $object = self::readableObject( $input['objectId'] );
        $attributes = self::ratingAttributes( $object );
        if ( isset( $input['attribute'] ) )
            $attribute = isset( $attributes[$input['attribute']] ) ? $attributes[$input['attribute']] : null;
        else
            $attribute = $attributes ? reset( $attributes ) : null;
        if ( !$attribute instanceof eZContentObjectAttribute )
            throw new expApiProblem( 404, 'The object has no rating attribute' . ( isset( $input['attribute'] ) ? ' ' . $input['attribute'] : '' ) . '.' );
        if ( $attribute->attribute( 'data_int' ) )
            throw new expApiProblem( 409, 'Rating is switched off for this attribute.', 'rating_disabled' );
        $result = ezsrServerFunctions::rateAttribute( (int)$attribute->attribute( 'id' ), (int)$attribute->attribute( 'version' ), (int)$input['rating'] );
        return array( 'rated' => (bool)$result['rated'], 'alreadyRated' => (bool)$result['already_rated'], 'attribute' => self::attributeShape( $attribute ) );
    }
}

}

?>
