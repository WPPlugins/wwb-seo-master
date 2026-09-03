<?php
/**
 * Manual, local-only backlink planning data.
 *
 * @package WWBSEOMA
 */

namespace WildWebBuilder\SEOMaster\Core;

final class BacklinkCenter {
	public const OPTION = 'wwb_seo_backlink_center';

	public function defaults(): array {
		return array(
			'enabled'       => 0,
			'strategy'      => '',
			'profile'       => array(
				'goal'     => 'authority',
				'audience' => '',
				'location' => '',
			),
			'ideas'         => array(),
			'ai_candidates' => array(),
			'items'         => array(),
		);
	}

	public function all(): array {
		$stored = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $stored ) ? $stored : array(), $this->defaults() );
	}

	public function enabled(): bool {
		return ! empty( $this->all()['enabled'] ); }

	public function saveSettings( array $input ): void {
		$data             = $this->all();
		$data['enabled']  = empty( $input['enabled'] ) ? 0 : 1;
		$data['strategy'] = sanitize_textarea_field( (string) ( $input['strategy'] ?? '' ) );
		update_option( self::OPTION, $data, false );
	}

	public function saveItem( array $input ): string {
		$data = $this->all();
		$id   = sanitize_key( (string) ( $input['id'] ?? '' ) );
		if ( $id === '' || ! isset( $data['items'][ $id ] ) ) {
			$id = 'link_' . wp_generate_uuid4();}
		$type                 = (string) ( $input['type'] ?? 'opportunity' );
		$status               = (string) ( $input['status'] ?? 'planned' );
		$allowedTypes         = array( 'opportunity', 'partner', 'citation', 'outreach' );
		$allowedStatuses      = array( 'planned', 'contacted', 'active', 'won', 'lost', 'broken', 'removed' );
		$data['items'][ $id ] = array(
			'id'        => $id,
			'type'      => in_array( $type, $allowedTypes, true ) ? $type : 'opportunity',
			'name'      => sanitize_text_field( (string) ( $input['name'] ?? '' ) ),
			'url'       => esc_url_raw( (string) ( $input['url'] ?? '' ) ),
			'contact'   => sanitize_email( (string) ( $input['contact'] ?? '' ) ),
			'status'    => in_array( $status, $allowedStatuses, true ) ? $status : 'planned',
			'relevance' => max( 0, min( 100, absint( $input['relevance'] ?? 0 ) ) ),
			'authority' => max( 0, min( 100, absint( $input['authority'] ?? 0 ) ) ),
			'traffic'   => max( 0, min( 100, absint( $input['traffic'] ?? 0 ) ) ),
			'placement' => max( 0, min( 100, absint( $input['placement'] ?? 0 ) ) ),
			'spam_risk' => max( 0, min( 100, absint( $input['spam_risk'] ?? 0 ) ) ),
			'notes'     => sanitize_textarea_field( (string) ( $input['notes'] ?? '' ) ),
			'updated'   => current_time( 'mysql' ),
		);
		update_option( self::OPTION, $data, false );
		return $id;
	}

	public function deleteItem( string $id ): void {
		$data = $this->all();
		unset( $data['items'][ sanitize_key( $id ) ] );
		update_option( self::OPTION, $data, false );
	}

	public function generateIdeas( array $input ): array {
		$data    = $this->all();
		$goal    = (string) ( $input['goal'] ?? 'authority' );
		$goal    = in_array( $goal, array( 'authority', 'local', 'services', 'content' ), true ) ? $goal : 'authority';
		$profile = array(
			'goal'     => $goal,
			'audience' => sanitize_text_field( (string) ( $input['audience'] ?? '' ) ),
			'location' => sanitize_text_field( (string) ( $input['location'] ?? '' ) ),
		);
		$postIds = get_posts(
			array(
				'post_type'        => array( 'post', 'page' ),
				'post_status'      => 'publish',
				'posts_per_page'   => 12,
				'orderby'          => 'modified',
				'order'            => 'DESC',
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$pages   = array();
		foreach ( is_array( $postIds ) ? $postIds : array() as $postId ) {
			$pages[] = array(
				'title' => sanitize_text_field( get_the_title( (int) $postId ) ),
				'url'   => esc_url_raw( get_permalink( (int) $postId ) ),
			);}
		$data['profile'] = $profile;
		$data['ideas']   = self::buildIdeas( $profile, $pages );
		update_option( self::OPTION, $data, false );
		return $data['ideas'];
	}

	public static function buildIdeas( array $profile, array $pages ): array {
		$audience = trim( (string) ( $profile['audience'] ?? '' ) );
		$location = trim( (string) ( $profile['location'] ?? '' ) );
		$who      = $audience !== '' ? $audience : __( 'your ideal customers', 'wwb-seo-master' );
		$ideas    = array(
			array(
				'priority' => 1,
				'type'     => 'content',
				'title'    => __( 'Create one resource people want to reference', 'wwb-seo-master' ),
				/* translators: %s: Description of the site's ideal audience. */
				'why'      => sprintf( __( 'A genuinely useful checklist, guide or original comparison for %s gives other sites a natural reason to link.', 'wwb-seo-master' ), $who ),
				'steps'    => __( 'Choose a recurring customer question, publish the best complete answer on your site, then show it to relevant publishers and partners.', 'wwb-seo-master' ),
			),
			array(
				'priority' => 2,
				'type'     => 'partner',
				'title'    => __( 'Ask real business partners for a relevant mention', 'wwb-seo-master' ),
				'why'      => __( 'Suppliers, associations, customers and complementary businesses are usually more relevant than random directories.', 'wwb-seo-master' ),
				'steps'    => __( 'List five organizations you already know. Suggest one specific page where your expertise or resource genuinely helps their readers.', 'wwb-seo-master' ),
			),
			array(
				'priority' => 3,
				'type'     => 'outreach',
				'title'    => __( 'Contribute expert knowledge, not a generic link request', 'wwb-seo-master' ),
				'why'      => __( 'A useful quote, example or guest contribution builds recognition and can earn an editorial link.', 'wwb-seo-master' ),
				/* translators: %s: Description of the site's ideal audience. */
				'steps'    => sprintf( __( 'Find publications read by %s and offer one concrete expert insight connected to their existing coverage. Personalize every message.', 'wwb-seo-master' ), $who ),
			),
			array(
				'priority' => 4,
				'type'     => 'citation',
				'title'    => __( 'Make trusted business profiles consistent', 'wwb-seo-master' ),
				'why'      => __( 'Accurate profiles help people and search engines verify the organization. Quality and consistency matter more than quantity.', 'wwb-seo-master' ),
				'steps'    => __( 'Check your official name, address, phone, website and category on major services relevant to your country and industry. Avoid bulk submission services.', 'wwb-seo-master' ),
			),
			array(
				'priority' => 5,
				'type'     => 'reclaim',
				'title'    => __( 'Reclaim mentions and lost links', 'wwb-seo-master' ),
				'why'      => __( 'Existing relationships and mentions are warmer opportunities than contacting strangers.', 'wwb-seo-master' ),
				'steps'    => __( 'Search manually for your brand, products and key people. Where a useful mention has no link—or points to an old URL—ask politely for a correction.', 'wwb-seo-master' ),
			),
		);
		if ( $location !== '' ) {
			/* translators: %s: Geographic area supplied by the user. */
			$localTitle = sprintf( __( 'Build local recognition in %s', 'wwb-seo-master' ), $location );
			$ideas[]    = array(
				'priority' => 2,
				'type'     => 'local',
				'title'    => $localTitle,
				'why'      => __( 'Local organizations, events and professional groups can provide both qualified visitors and strong geographic relevance.', 'wwb-seo-master' ),
				'steps'    => __( 'Identify chambers, associations, community resources, events and local media where a genuine membership, contribution or story makes sense.', 'wwb-seo-master' ),
			);
		}
		foreach ( array_slice( $pages, 0, 3 ) as $page ) {
			$title = sanitize_text_field( (string) ( $page['title'] ?? '' ) );
			if ( $title === '' ) {
				continue;}
			/* translators: %s: Page title. */
			$ideaTitle = sprintf( __( 'Strengthen “%s”', 'wwb-seo-master' ), $title );
			$ideas[]   = array(
				'priority' => 3,
				'type'     => 'page',
				'title'    => $ideaTitle,
				'why'      => __( 'This existing page can become easier to cite by adding a clearer answer, evidence, examples or a reusable checklist.', 'wwb-seo-master' ),
				'steps'    => __( 'Improve the page first. Then identify a small number of relevant resources whose readers would benefit from it; never send a mass request.', 'wwb-seo-master' ),
				'url'      => esc_url_raw( (string) ( $page['url'] ?? '' ) ),
			);
		}
		usort( $ideas, static fn( array $a, array $b ): int=>( $a['priority'] ?? 99 ) <=> ( $b['priority'] ?? 99 ) );
		return array_slice( $ideas, 0, 10 );
	}

	public function adoptIdea( int $index ): void {
		$data = $this->all();
		$idea = $data['ideas'][ $index ] ?? null;
		if ( ! is_array( $idea ) ) {
			return;}
		$this->saveItem(
			array(
				'type'      => 'opportunity',
				'name'      => (string) ( $idea['title'] ?? '' ),
				'url'       => (string) ( $idea['url'] ?? '' ),
				'status'    => 'planned',
				'relevance' => 80,
				'authority' => 50,
				'traffic'   => 40,
				'placement' => 60,
				'spam_risk' => 10,
				'notes'     => (string) ( $idea['steps'] ?? '' ),
			)
		);
	}

	public function saveAICandidates( array $candidates ): void {
		$data                  = $this->all();
		$data['ai_candidates'] = array_slice( $candidates, 0, 8 );
		update_option( self::OPTION, $data, false );
	}

	public function adoptAICandidates( array $indexes ): int {
		$data       = $this->all();
		$candidates = is_array( $data['ai_candidates'] ?? null ) ? $data['ai_candidates'] : array();
		$added      = 0;
		foreach ( array_unique( array_map( 'absint', $indexes ) ) as $index ) {
			$item = $candidates[ $index ] ?? null;
			if ( ! is_array( $item ) ) {
				continue;}
			$this->saveItem(
				array(
					'type'      => 'opportunity',
					'name'      => (string) ( $item['name'] ?? '' ),
					'url'       => (string) ( $item['url'] ?? '' ),
					'status'    => 'planned',
					'relevance' => (int) ( $item['relevance'] ?? 50 ),
					'authority' => 50,
					'traffic'   => 40,
					'placement' => 60,
					'spam_risk' => (string) ( $item['risk'] ?? 'medium' ) === 'low' ? 10 : 35,
					'notes'     => (string) ( $item['reason'] ?? '' ) . ' ' . (string) ( $item['approach'] ?? '' ),
				)
			);
			++$added;}
		return $added;
	}

	public function aiContext(): array {
		$data    = $this->all();
		$profile = is_array( $data['profile'] ?? null ) ? $data['profile'] : array();
		$ids     = get_posts(
			array(
				'post_type'        => array( 'post', 'page' ),
				'post_status'      => 'publish',
				'posts_per_page'   => 8,
				'orderby'          => 'modified',
				'order'            => 'DESC',
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$pages   = array();
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			$pages[] = array(
				'title' => sanitize_text_field( get_the_title( (int) $id ) ),
				'url'   => esc_url_raw( get_permalink( (int) $id ) ),
			);}
		return array(
			'site_name' => sanitize_text_field( get_bloginfo( 'name' ) ),
			'site_url'  => esc_url_raw( home_url( '/' ) ),
			'goal'      => sanitize_key( (string) ( $profile['goal'] ?? 'authority' ) ),
			'audience'  => sanitize_text_field( (string) ( $profile['audience'] ?? '' ) ),
			'location'  => sanitize_text_field( (string) ( $profile['location'] ?? '' ) ),
			'pages'     => $pages,
		);
	}

	public function items( string $type = '' ): array {
		$items = array_values( array_filter( $this->all()['items'], 'is_array' ) );
		if ( $type !== '' ) {
			$items = array_values( array_filter( $items, static fn( array $item ): bool=>( $item['type'] ?? '' ) === $type ) );}
		usort( $items, static fn( array $a, array $b ): int=>strcmp( (string) ( $b['updated'] ?? '' ), (string) ( $a['updated'] ?? '' ) ) );
		return $items;
	}

	public static function qualityScore( array $item ): array {
		$relevance = max( 0, min( 100, (int) ( $item['relevance'] ?? 0 ) ) );
		$authority = max( 0, min( 100, (int) ( $item['authority'] ?? 0 ) ) );
		$traffic   = max( 0, min( 100, (int) ( $item['traffic'] ?? 0 ) ) );
		$placement = max( 0, min( 100, (int) ( $item['placement'] ?? 0 ) ) );
		$spam      = max( 0, min( 100, (int) ( $item['spam_risk'] ?? 0 ) ) );
		$score     = (int) round( ( $relevance * .35 ) + ( $authority * .25 ) + ( $traffic * .15 ) + ( $placement * .15 ) + ( ( 100 - $spam ) * .10 ) );
		$label     = $score >= 80 ? __( 'Excellent', 'wwb-seo-master' ) : ( $score >= 60 ? __( 'Good', 'wwb-seo-master' ) : ( $score >= 40 ? __( 'Review', 'wwb-seo-master' ) : __( 'Weak', 'wwb-seo-master' ) ) );
		return array(
			'score' => $score,
			'label' => $label,
		);
	}
}
