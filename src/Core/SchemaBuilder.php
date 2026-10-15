<?php
/**
 * WWB SEO Master
 *
 * Copyright (c) 2026 Wild Web Builder
 * https://wildwebbuilder.com
 *
 * Licensed under the GNU General Public License v2.0 or later.
 * You may redistribute and modify this software under the GPL.
 *
 * @package WWBSEOMA
 * @copyright 2026 Wild Web Builder
 * @license GPL-2.0-or-later
 */

namespace WildWebBuilder\SEOMaster\Core;

final class SchemaBuilder {
	public function types(): array {
		return array(
			'WebPage'       => array(
				'label'       => 'Web page',
				'google'      => false,
				'description' => 'Use for a normal page that does not have a more specific content type.',
				'fields'      => array(),
			),
			'Article'       => array(
				'label'       => 'Article',
				'google'      => true,
				'description' => 'Use for news, blog and editorial articles.',
				'fields'      => array(
					'headline'    => $this->field( 'Headline', 'text', true, 'Use a specific headline. Recommended maximum: 110 characters.', 110 ),
					'image'       => $this->field( 'Main image URL', 'url', true, 'Use a crawlable, representative image. Multiple aspect ratios are ideal.' ),
					'author_name' => $this->field( 'Author name', 'text', true, 'Use the real person or organization shown on the page.' ),
					'author_url'  => $this->field( 'Author profile URL', 'url', false, 'Recommended: link to an author profile that identifies the author.' ),
				),
			),
			'LocalBusiness' => array(
				'label'       => 'Local business',
				'google'      => true,
				'description' => 'Use for a physical business customers can visit or contact locally.',
				'fields'      => array(
					'name'           => $this->field( 'Business name', 'text', true, 'Use the same public name shown on the page.', 120 ),
					'image'          => $this->field( 'Business image URL', 'url', true, 'Use a representative crawlable image.' ),
					'telephone'      => $this->field( 'Telephone', 'text', true, 'Include the country code, for example +47 12 34 56 78.' ),
					'price_range'    => $this->field( 'Price range', 'text', false, 'Recommended examples: $, $$, €€ or 200–1000 NOK.' ),
					'street_address' => $this->field( 'Street address', 'text', true, 'Enter the complete street address.' ),
					'locality'       => $this->field( 'City / locality', 'text', true, 'Enter the city or locality.' ),
					'postal_code'    => $this->field( 'Postal code', 'text', true, 'Enter the postal or ZIP code.' ),
					'country'        => $this->field( 'Country code', 'text', true, 'Use a two-letter ISO code, for example NO, SE or US.', 2 ),
					'latitude'       => $this->field( 'Latitude', 'number', false, 'Recommended: decimal latitude from Google Maps.' ),
					'longitude'      => $this->field( 'Longitude', 'number', false, 'Recommended: decimal longitude from Google Maps.' ),
					'opening_hours'  => $this->field( 'Opening hours', 'lines', false, 'Recommended: one Schema.org value per line, for example Mo-Fr 09:00-17:00.' ),
					'same_as'        => $this->field( 'Official profile URLs', 'lines', false, 'Recommended: one verified social or directory profile URL per line.' ),
				),
			),
			'Product'       => array(
				'label'       => 'Product',
				'google'      => true,
				'description' => 'Use for a specific product. WooCommerce products are filled automatically when possible.',
				'fields'      => array(
					'name'         => $this->field( 'Product name', 'text', true, 'Use the exact product name shown on the page.', 150 ),
					'image'        => $this->field( 'Product image URL', 'url', true, 'Use a clear crawlable product image.' ),
					'brand'        => $this->field( 'Brand', 'text', false, 'Recommended when the product has a recognized brand.' ),
					'sku'          => $this->field( 'SKU', 'text', false, 'Recommended: the merchant-specific stock keeping unit.' ),
					'price'        => $this->field( 'Price', 'number', true, 'Enter only the numeric price, without a currency symbol.' ),
					'currency'     => $this->field( 'Currency', 'text', true, 'Use a three-letter ISO code, for example NOK, EUR or USD.', 3 ),
					'availability' => $this->field(
						'Availability',
						'select',
						true,
						'Select the current availability.',
						array(
							'InStock'    => 'In stock',
							'OutOfStock' => 'Out of stock',
							'PreOrder'   => 'Pre-order',
							'BackOrder'  => 'Back order',
						)
					),
					'product_url'  => $this->field( 'Purchase URL', 'url', false, 'Recommended: the canonical page where the product can be purchased.' ),
				),
			),
			'Event'         => array(
				'label'       => 'Event',
				'google'      => true,
				'description' => 'Use for a real event with a date, time and physical or online location.',
				'fields'      => array(
					'name'            => $this->field( 'Event name', 'text', true, 'Use the full event name shown on the page.', 150 ),
					'start_date'      => $this->field( 'Start date and time', 'datetime-local', true, 'Include the correct local date and time.' ),
					'end_date'        => $this->field( 'End date and time', 'datetime-local', false, 'Recommended when the event has a known end time.' ),
					'attendance_mode' => $this->field(
						'Attendance mode',
						'select',
						true,
						'Choose whether the event is physical, online or mixed.',
						array(
							'OfflineEventAttendanceMode' => 'In person',
							'OnlineEventAttendanceMode'  => 'Online',
							'MixedEventAttendanceMode'   => 'Mixed',
						)
					),
					'venue_name'      => $this->field( 'Venue name or online label', 'text', true, 'For online events, use a clear label such as Online event.' ),
					'location_url'    => $this->field( 'Online event URL', 'url', false, 'Required for an online or mixed event.' ),
					'street_address'  => $this->field( 'Venue street address', 'text', false, 'Required for an in-person or mixed event.' ),
					'locality'        => $this->field( 'Venue city', 'text', false, 'Required for an in-person or mixed event.' ),
					'postal_code'     => $this->field( 'Venue postal code', 'text', false, 'Recommended for physical events.' ),
					'country'         => $this->field( 'Venue country code', 'text', false, 'Use a two-letter ISO code.', 2 ),
					'image'           => $this->field( 'Event image URL', 'url', false, 'Recommended: a representative crawlable event image.' ),
					'ticket_url'      => $this->field( 'Ticket URL', 'url', false, 'Recommended when tickets or registration are available.' ),
					'price'           => $this->field( 'Ticket price', 'number', false, 'Enter 0 for a free event, or the numeric price.' ),
					'currency'        => $this->field( 'Ticket currency', 'text', false, 'Use a three-letter ISO code.', 3 ),
				),
			),
			'Recipe'        => array(
				'label'       => 'Recipe',
				'google'      => true,
				'description' => 'Use only when the page contains a complete recipe visible to visitors.',
				'fields'      => array(
					'name'            => $this->field( 'Recipe name', 'text', true, 'Use the dish name shown on the page.', 150 ),
					'image'           => $this->field( 'Recipe image URL', 'url', true, 'Use a crawlable image of the finished recipe.' ),
					'author_name'     => $this->field( 'Author name', 'text', true, 'Use the person or organization shown as the recipe author.' ),
					'prep_time'       => $this->field( 'Preparation time', 'text', false, 'Recommended ISO 8601 duration, for example PT20M.' ),
					'cook_time'       => $this->field( 'Cooking time', 'text', false, 'Recommended ISO 8601 duration, for example PT45M.' ),
					'total_time'      => $this->field( 'Total time', 'text', false, 'Recommended ISO 8601 duration, for example PT1H5M.' ),
					'recipe_yield'    => $this->field( 'Yield / servings', 'text', false, 'Recommended: for example 4 servings or 24 cookies.' ),
					'recipe_category' => $this->field( 'Category', 'text', false, 'Recommended: for example Dinner, Dessert or Drink.' ),
					'recipe_cuisine'  => $this->field( 'Cuisine', 'text', false, 'Recommended: for example Norwegian, Italian or Mediterranean.' ),
					'ingredients'     => $this->field( 'Ingredients', 'lines', true, 'Enter one ingredient per line exactly as shown on the page.' ),
					'instructions'    => $this->field( 'Instructions', 'lines', true, 'Enter one complete instruction step per line. Do not include “Step 1” in the text.' ),
					'calories'        => $this->field( 'Calories per serving', 'text', false, 'Optional example: 420 calories. Add a yield when calories are provided.' ),
				),
			),
			'VideoObject'   => array(
				'label'       => 'Video',
				'google'      => true,
				'description' => 'Use when visitors can watch the video on this page.',
				'fields'      => array(
					'name'          => $this->field( 'Video title', 'text', true, 'Use a unique descriptive title. Recommended: 30–100 characters.', 100 ),
					'description'   => $this->field( 'Video description', 'textarea', true, 'Explain what the video contains. Recommended: 80–200 characters.', 200 ),
					'thumbnail_url' => $this->field( 'Thumbnail URL', 'url', true, 'Use a crawlable thumbnail that represents the video.' ),
					'upload_date'   => $this->field( 'Upload date', 'datetime-local', true, 'Use the original publication date and time.' ),
					'duration'      => $this->field( 'Duration', 'text', false, 'Recommended ISO 8601 duration, for example PT1M33S.' ),
					'content_url'   => $this->field( 'Video file URL', 'url', false, 'Recommended: direct URL to the video file.' ),
					'embed_url'     => $this->field( 'Embed player URL', 'url', false, 'Recommended when a direct video file URL is unavailable.' ),
				),
			),
			'Organization'  => array(
				'label'       => 'Organization',
				'google'      => false,
				'description' => 'Use for an organization profile or about page. Site-wide organization data remains connected.',
				'fields'      => array(
					'name'      => $this->field( 'Organization name', 'text', true, 'Use the official name.', 150 ),
					'logo'      => $this->field( 'Logo URL', 'url', true, 'Use a crawlable logo image.' ),
					'telephone' => $this->field( 'Telephone', 'text', false, 'Recommended when publicly displayed.' ),
					'email'     => $this->field( 'Email', 'email', false, 'Recommended only when publicly displayed.' ),
					'same_as'   => $this->field( 'Official profile URLs', 'lines', false, 'One official profile URL per line.' ),
				),
			),
			'Person'        => array(
				'label'       => 'Person',
				'google'      => false,
				'description' => 'Use for a public author, expert, employee or profile page.',
				'fields'      => array(
					'name'      => $this->field( 'Full name', 'text', true, 'Use the real name shown on the page.', 150 ),
					'image'     => $this->field( 'Profile image URL', 'url', false, 'Recommended: a crawlable image of the person.' ),
					'job_title' => $this->field( 'Job title', 'text', false, 'Recommended when shown on the page.' ),
					'works_for' => $this->field( 'Organization', 'text', false, 'Recommended when shown on the page.' ),
					'same_as'   => $this->field( 'Official profile URLs', 'lines', false, 'One official profile URL per line.' ),
				),
			),
			'Service'       => array(
				'label'       => 'Service',
				'google'      => false,
				'description' => 'Use for a page describing a service. This improves meaning but is not a Google rich result type.',
				'fields'      => array(
					'name'         => $this->field( 'Service name', 'text', true, 'Use the service name shown in the main heading.', 150 ),
					'provider'     => $this->field( 'Provider name', 'text', true, 'Use the business or person providing the service.' ),
					'area_served'  => $this->field( 'Area served', 'text', false, 'Recommended: city, region or country served.' ),
					'service_type' => $this->field( 'Service category', 'text', false, 'Recommended: a clear category such as Web design or Plumbing.' ),
				),
			),
		);
	}

	public function data( int $postId ): array {
		$decoded = json_decode( ( new Meta() )->get( $postId, 'schema_data' ), true );
		return is_array( $decoded ) ? $decoded : array();
	}

	public function sanitize( string $type, mixed $input ): array {
		$types = $this->types();
		if ( ! isset( $types[ $type ] ) ) {
			$type = 'WebPage';}
		$input  = is_array( $input ) ? $input : array();
		$output = array();
		foreach ( $types[ $type ]['fields'] as $key => $field ) {
			$value = $input[ $key ] ?? '';
			if ( $field['type'] === 'lines' ) {
				$lines          = is_array( $value ) ? $value : preg_split( '/\R/u', (string) $value );
				$lines          = is_array( $lines ) ? $lines : array();
				$output[ $key ] = array_values( array_filter( array_map( 'sanitize_text_field', $lines ), static fn( $line )=>$line !== '' ) );
			} elseif ( $field['type'] === 'url' ) {
				$output[ $key ] = esc_url_raw( (string) $value );
			} elseif ( $field['type'] === 'email' ) {
				$output[ $key ] = sanitize_email( (string) $value );
			} elseif ( $field['type'] === 'number' ) {
				$output[ $key ] = $this->sanitizeNumber( $value, $key );
			} elseif ( $field['type'] === 'select' ) {
				$output[ $key ] = isset( $field['choices'][ (string) $value ] ) ? (string) $value : '';
			} elseif ( $field['type'] === 'textarea' ) {
				$output[ $key ] = sanitize_textarea_field( (string) $value );
			} else {
				$output[ $key ] = sanitize_text_field( (string) $value );
			}
		}
		return $output;
	}

	public function validate( string $type, array $data ): array {
		$definition = $this->types()[ $type ] ?? $this->types()['WebPage'];
		$errors     = array();
		foreach ( $definition['fields'] as $key => $field ) {
			if ( ! empty( $field['required'] ) && empty( $data[ $key ] ) ) {
				/* translators: %s: Schema field label. */
				$errors[ $key ] = sprintf( __( '%s is required.', 'wwb-seo-master' ), $field['label'] );
			}
		}
		if ( $type === 'Event' ) {
			$mode = $data['attendance_mode'] ?? '';
			if ( in_array( $mode, array( 'OnlineEventAttendanceMode', 'MixedEventAttendanceMode' ), true ) && empty( $data['location_url'] ) ) {
				$errors['location_url'] = __( 'Online event URL is required for online or mixed events.', 'wwb-seo-master' );}
			if ( in_array( $mode, array( 'OfflineEventAttendanceMode', 'MixedEventAttendanceMode' ), true ) && ( empty( $data['street_address'] ) || empty( $data['locality'] ) ) ) {
				$errors['street_address'] = __( 'A street address and city are required for in-person or mixed events.', 'wwb-seo-master' );}
		}
		if ( $type === 'Recipe' && ! empty( $data['calories'] ) && empty( $data['recipe_yield'] ) ) {
			$errors['recipe_yield'] = __( 'Yield is required when calories are provided.', 'wwb-seo-master' );}
		if ( $type === 'VideoObject' && empty( $data['content_url'] ) && empty( $data['embed_url'] ) ) {
			$errors['content_url'] = __( 'Add a video file URL or an embed player URL.', 'wwb-seo-master' );}
		return $errors;
	}

	public function resolvedData( int $postId, string $type, array $data, string $title ): array {
		$data     = $this->sanitize( $type, $data );
		$defaults = ( new SchemaDefaults( $this ) )->dataForType( $type );
		foreach ( $defaults as $key => $value ) {
			if ( ! isset( $data[ $key ] ) || $data[ $key ] === '' || $data[ $key ] === array() ) {
				$data[ $key ] = $value;
			}
		}
		if ( $type === 'Article' ) {
			$post = get_post( $postId );
			if ( $data['headline'] === '' ) {
				$data['headline'] = $title;}
			if ( $data['image'] === '' && has_post_thumbnail( $postId ) ) {
				$data['image'] = (string) wp_get_attachment_image_url( get_post_thumbnail_id( $postId ), 'full' );}
			if ( $data['image'] === '' ) {
				$customLogo = absint( get_theme_mod( 'custom_logo' ) );
				if ( $customLogo > 0 ) {
					$data['image'] = (string) wp_get_attachment_image_url( $customLogo, 'full' );}
			}
			if ( $data['author_name'] === '' && $post instanceof \WP_Post ) {
				$data['author_name'] = (string) get_the_author_meta( 'display_name', (int) $post->post_author );}
			if ( $data['author_url'] === '' && $post instanceof \WP_Post ) {
				$data['author_url'] = (string) get_author_posts_url( (int) $post->post_author );}
		}
		return $data;
	}

	public function node( int $postId, string $type, array $data, string $canonical, string $title, string $description ): array {
		$data = $this->resolvedData( $postId, $type, $data, $title );
		if ( $this->validate( $type, $data ) !== array() || $type === 'WebPage' ) {
			return array();}
		$id     = $canonical . '#' . strtolower( $type );
		$common = array(
			'@type'       => $type,
			'@id'         => $id,
			'url'         => $canonical,
			'name'        => $data['name'] ?? $data['headline'] ?? $title,
			'description' => $data['description'] ?? $description,
		);
		$common = array_filter( $common, static fn( $value )=>$value !== '' );
		if ( $type === 'Article' ) {
			return array_merge(
				$common,
				array(
					'headline'         => $data['headline'],
					'image'            => array( $data['image'] ),
					'author'           => array_filter(
						array(
							'@type' => 'Person',
							'@id'   => $data['author_url'] !== '' ? untrailingslashit( $data['author_url'] ) . '#person' : '',
							'name'  => $data['author_name'],
							'url'   => $data['author_url'],
						)
					),
					'publisher'        => array( '@id' => trailingslashit( home_url( '/' ) ) . '#organization' ),
					'datePublished'    => get_the_date( 'c', $postId ),
					'dateModified'     => get_the_modified_date( 'c', $postId ),
					'mainEntityOfPage' => array( '@id' => $canonical . '#webpage' ),
				)
			);
		}
		if ( $type === 'LocalBusiness' ) {
			$node = array_merge(
				$common,
				array(
					'image'      => $data['image'],
					'telephone'  => $data['telephone'],
					'priceRange' => $data['price_range'],
					'address'    => array_filter(
						array(
							'@type'           => 'PostalAddress',
							'streetAddress'   => $data['street_address'],
							'addressLocality' => $data['locality'],
							'postalCode'      => $data['postal_code'],
							'addressCountry'  => $data['country'],
						)
					),
				)
			);
			if ( $data['latitude'] !== '' && $data['longitude'] !== '' ) {
				$node['geo'] = array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => (float) $data['latitude'],
					'longitude' => (float) $data['longitude'],
				);}
			if ( $data['opening_hours'] !== array() ) {
				$node['openingHours'] = $data['opening_hours'];}
			if ( $data['same_as'] !== array() ) {
				$node['sameAs'] = $data['same_as'];}
			return array_filter( $node, static fn( $value )=>$value !== '' && $value !== array() );
		}
		if ( $type === 'Product' ) {
			if ( function_exists( 'wc_get_product' ) && get_post_type( $postId ) === 'product' ) {
				return array();}
			return array_filter(
				array_merge(
					$common,
					array(
						'image'  => array( $data['image'] ),
						'sku'    => $data['sku'],
						'brand'  => $data['brand'] !== '' ? array(
							'@type' => 'Brand',
							'name'  => $data['brand'],
						) : array(),
						'offers' => array(
							'@type'         => 'Offer',
							'url'           => $data['product_url'] ? $data['product_url'] : $canonical,
							'price'         => $data['price'],
							'priceCurrency' => strtoupper( $data['currency'] ),
							'availability'  => 'https://schema.org/' . $data['availability'],
						),
					)
				),
				static fn( $value )=>$value !== '' && $value !== array()
			);
		}
		if ( $type === 'Event' ) {
			$place    = array(
				'@type'   => 'Place',
				'name'    => $data['venue_name'],
				'address' => array_filter(
					array(
						'@type'           => 'PostalAddress',
						'streetAddress'   => $data['street_address'],
						'addressLocality' => $data['locality'],
						'postalCode'      => $data['postal_code'],
						'addressCountry'  => $data['country'],
					)
				),
			);
			$virtual  = array(
				'@type' => 'VirtualLocation',
				'url'   => $data['location_url'],
			);
			$location = match ( $data['attendance_mode'] ) {
				'OnlineEventAttendanceMode'=>$virtual, 'MixedEventAttendanceMode'=>array( $place, $virtual ), default=>$place};
			$node = array_merge(
				$common,
				array(
					'startDate'           => $this->dateTime( $data['start_date'] ),
					'endDate'             => $this->dateTime( $data['end_date'] ),
					'eventAttendanceMode' => 'https://schema.org/' . $data['attendance_mode'],
					'eventStatus'         => 'https://schema.org/EventScheduled',
					'location'            => $location,
					'image'               => $data['image'] !== '' ? array( $data['image'] ) : array(),
				)
			);
			if ( $data['ticket_url'] !== '' ) {
				$node['offers'] = array_filter(
					array(
						'@type'         => 'Offer',
						'url'           => $data['ticket_url'],
						'price'         => $data['price'],
						'priceCurrency' => strtoupper( $data['currency'] ),
						'availability'  => 'https://schema.org/InStock',
					)
				);}
			return array_filter( $node, static fn( $value )=>$value !== '' && $value !== array() );
		}
		if ( $type === 'Recipe' ) {
			return array_filter(
				array_merge(
					$common,
					array(
						'image'              => array( $data['image'] ),
						'author'             => array(
							'@type' => 'Person',
							'name'  => $data['author_name'],
						),
						'prepTime'           => $data['prep_time'],
						'cookTime'           => $data['cook_time'],
						'totalTime'          => $data['total_time'],
						'recipeYield'        => $data['recipe_yield'],
						'recipeCategory'     => $data['recipe_category'],
						'recipeCuisine'      => $data['recipe_cuisine'],
						'recipeIngredient'   => $data['ingredients'],
						'recipeInstructions' => array_map(
							static fn( $step )=>array(
								'@type' => 'HowToStep',
								'text'  => $step,
							),
							$data['instructions']
						),
						'nutrition'          => $data['calories'] !== '' ? array(
							'@type'    => 'NutritionInformation',
							'calories' => $data['calories'],
						) : array(),
					)
				),
				static fn( $value )=>$value !== '' && $value !== array()
			);
		}
		if ( $type === 'VideoObject' ) {
			return array_filter(
				array_merge(
					$common,
					array(
						'thumbnailUrl' => array( $data['thumbnail_url'] ),
						'uploadDate'   => $this->dateTime( $data['upload_date'] ),
						'duration'     => $data['duration'],
						'contentUrl'   => $data['content_url'],
						'embedUrl'     => $data['embed_url'],
					)
				),
				static fn( $value )=>$value !== ''
			);
		}
		if ( $type === 'Organization' ) {
			return array_filter(
				array_merge(
					$common,
					array(
						'logo'      => array(
							'@type' => 'ImageObject',
							'url'   => $data['logo'],
						),
						'telephone' => $data['telephone'],
						'email'     => $data['email'],
						'sameAs'    => $data['same_as'],
					)
				),
				static fn( $value )=>$value !== '' && $value !== array()
			);
		}
		if ( $type === 'Person' ) {
			return array_filter(
				array_merge(
					$common,
					array(
						'image'    => $data['image'],
						'jobTitle' => $data['job_title'],
						'worksFor' => $data['works_for'] !== '' ? array(
							'@type' => 'Organization',
							'name'  => $data['works_for'],
						) : array(),
						'sameAs'   => $data['same_as'],
					)
				),
				static fn( $value )=>$value !== '' && $value !== array()
			);
		}
		if ( $type === 'Service' ) {
			return array_filter(
				array_merge(
					$common,
					array(
						'provider'    => array(
							'@type' => 'Organization',
							'name'  => $data['provider'],
						),
						'areaServed'  => $data['area_served'],
						'serviceType' => $data['service_type'],
					)
				),
				static fn( $value )=>$value !== ''
			);
		}
		return array();
	}

	private function field( string $label, string $type, bool $required, string $description, mixed $extra = null ): array {
		$field = compact( 'label', 'type', 'required', 'description' );
		if ( is_array( $extra ) ) {
			$field['choices'] = $extra;
		} elseif ( is_int( $extra ) ) {
			$field['maxlength'] = $extra;
		} elseif ( is_string( $extra ) ) {
			$field['placeholder'] = $extra;}
		return $field;
	}

	private function sanitizeNumber( mixed $value, string $key ): string {
		$value = trim( str_replace( array( "\u{2212}", "\u{2013}", "\u{2014}" ), '-', (string) $value ) );
		if ( preg_match( '/^-?\d+,\d+$/', $value ) ) {
			$value = str_replace( ',', '.', $value );
		}
		if ( ! is_numeric( $value ) ) {
			return '';
		}
		$number = (float) $value;
		if ( 'latitude' === $key && ( $number < -90 || $number > 90 ) ) {
			return '';
		}
		if ( 'longitude' === $key && ( $number < -180 || $number > 180 ) ) {
			return '';
		}
		return (string) $number;
	}

	private function dateTime( string $value ): string {
		if ( $value === '' ) {
			return '';}
		try {
			return ( new \DateTimeImmutable( $value, wp_timezone() ) )->format( 'c' );
		} catch ( \Exception ) {
			return '';}
	}
}
