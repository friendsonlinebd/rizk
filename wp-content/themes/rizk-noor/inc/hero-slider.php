<?php
/**
 * Home hero slider.
 *
 * Owner adds images in wp-admin: Appearance > Hero Slider (pick from the media library, drag to reorder).
 * No images chosen = the built-in "downloadable files" card is shown, so the hero is never empty.
 * Rendered by the dynamic block <!-- wp:rizk/hero-slider /--> used in templates/front-page.html.
 */

const RIZK_HERO_OPTION = 'rizk_hero_slides';

add_action( 'admin_init', function () {
	register_setting( 'rizk_hero', RIZK_HERO_OPTION, array(
		'type'              => 'string',
		'sanitize_callback' => function ( $value ) {
			$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
			return implode( ',', array_slice( array_values( array_unique( $ids ) ), 0, 12 ) );
		},
		'default'           => '',
	) );
} );

add_action( 'admin_menu', function () {
	add_theme_page( 'Hero Slider', 'Hero Slider', 'edit_theme_options', 'rizk-hero-slider', function () {
		$ids = array_filter( array_map( 'absint', explode( ',', (string) get_option( RIZK_HERO_OPTION, '' ) ) ) );
		?>
		<div class="wrap">
			<h1>হোম পেজ হিরো স্লাইডার</h1>
			<p>হোম পেজের উপরের ছবিগুলো এখানে বেছে নিন (সর্বোচ্চ ১২টি)। ছবি টেনে এনে ক্রম বদলানো যায়। একটি ছবি দিলে স্লাইড হবে না, দুই বা বেশি দিলে নিজে নিজে ঘুরবে। ছবি না দিলে ডিফল্ট কার্ড দেখাবে। সুপারিশ: ৪:৩ মাপ, যেমন ১২০০×৯০০ px।</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'rizk_hero' ); ?>
				<input type="hidden" id="rizk-hero-ids" name="<?php echo esc_attr( RIZK_HERO_OPTION ); ?>" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
				<ul id="rizk-hero-list" style="display:flex;flex-wrap:wrap;gap:12px;margin:16px 0;padding:0;list-style:none">
					<?php foreach ( $ids as $id ) : ?>
						<li data-id="<?php echo (int) $id; ?>" style="position:relative;cursor:move;border:1px solid #c3c4c7;border-radius:6px;overflow:hidden;background:#fff">
							<?php echo wp_get_attachment_image( $id, array( 160, 120 ), false, array( 'style' => 'display:block;width:160px;height:120px;object-fit:cover' ) ); ?>
							<button type="button" class="button-link rizk-hero-remove" style="position:absolute;top:4px;right:4px;background:#fff;border-radius:50%;width:24px;height:24px;color:#b32d2e;font-size:16px;line-height:22px" aria-label="Remove">×</button>
						</li>
					<?php endforeach; ?>
				</ul>
				<p><button type="button" class="button" id="rizk-hero-add">ছবি যোগ করুন</button></p>
				<?php submit_button( 'সংরক্ষণ করুন' ); ?>
			</form>
		</div>
		<?php
	} );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'appearance_page_rizk-hero-slider' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'jquery-ui-sortable' );
	wp_add_inline_script( 'jquery-ui-sortable', <<<'JS'
jQuery(function($){
 var $list=$('#rizk-hero-list'),$ids=$('#rizk-hero-ids');
 function sync(){$ids.val($list.children().map(function(){return $(this).data('id');}).get().join(','));}
 $list.sortable({update:sync});
 $list.on('click','.rizk-hero-remove',function(){$(this).closest('li').remove();sync();});
 var frame;
 $('#rizk-hero-add').on('click',function(e){e.preventDefault();
  frame=frame||wp.media({title:'হিরো স্লাইডারের ছবি',button:{text:'যোগ করুন'},multiple:true,library:{type:'image'}});
  frame.off('select').on('select',function(){frame.state().get('selection').each(function(a){a=a.toJSON();
   if($list.children('[data-id="'+a.id+'"]').length||$list.children().length>=12)return;
   var src=(a.sizes&&a.sizes.thumbnail)?a.sizes.thumbnail.url:a.url;
   $list.append('<li data-id="'+a.id+'" style="position:relative;cursor:move;border:1px solid #c3c4c7;border-radius:6px;overflow:hidden;background:#fff"><img src="'+src+'" style="display:block;width:160px;height:120px;object-fit:cover"><button type="button" class="button-link rizk-hero-remove" style="position:absolute;top:4px;right:4px;background:#fff;border-radius:50%;width:24px;height:24px;color:#b32d2e;font-size:16px;line-height:22px" aria-label="Remove">×</button></li>');});
   sync();});
  frame.open();});
});
JS
	);
} );

add_action( 'init', function () {
	register_block_type( 'rizk/hero-slider', array(
		'render_callback' => function () {
			$ids   = array_filter( array_map( 'absint', explode( ',', (string) get_option( RIZK_HERO_OPTION, '' ) ) ) );
			$slides = array();
			foreach ( $ids as $i => $id ) {
				if ( wp_attachment_is_image( $id ) ) {
					$slides[] = wp_get_attachment_image( $id, 'large', false, array(
						'class'    => 'rz-slide-img',
						'loading'  => 0 === count( $slides ) ? 'eager' : 'lazy',
						'sizes'    => '(max-width: 820px) 92vw, 520px',
						'decoding' => 'async',
					) );
				}
			}
			if ( ! $slides ) {
				return '<div class="rz-hero-art"><div class="rz-sheet"><div class="rz-sheet-title">ডাউনলোডযোগ্য ফাইল</div><div class="rz-sheet-grid"><span style="color:#E07A5F;border-color:#E07A5F">PDF</span><span style="color:#2A6E9E;border-color:#2A6E9E">MP4</span><span style="color:#1F5C4A;border-color:#1F5C4A">ZIP</span><span>PNG</span><span>PSD</span><span>EPUB</span></div></div></div>';
			}
			$multi = count( $slides ) > 1;
			$html  = '<div class="rz-hero-art rz-has-slider"><div class="rz-slider" role="region" aria-roledescription="carousel" aria-label="ছবির স্লাইডার"><div class="rz-slider-track">';
			foreach ( $slides as $n => $img ) {
				$html .= '<div class="rz-slide" role="group" aria-label="' . ( $n + 1 ) . ' / ' . count( $slides ) . '">' . $img . '</div>';
			}
			$html .= '</div>';
			if ( $multi ) {
				$html .= '<button type="button" class="rz-slider-btn rz-prev" aria-label="আগের ছবি">‹</button><button type="button" class="rz-slider-btn rz-next" aria-label="পরের ছবি">›</button><div class="rz-slider-dots">';
				foreach ( $slides as $n => $img ) {
					$html .= '<button type="button" aria-label="ছবি ' . ( $n + 1 ) . '"' . ( 0 === $n ? ' aria-current="true"' : '' ) . '></button>';
				}
				$html .= '</div>';
				add_action( 'wp_footer', 'rizk_hero_slider_js', 20 );
			}
			return $html . '</div></div>';
		},
	) );
} );

function rizk_hero_slider_js() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
<script>
(function(){
document.querySelectorAll('.rz-slider').forEach(function(s){
 var t=s.querySelector('.rz-slider-track'),sl=s.querySelectorAll('.rz-slide'),d=s.querySelectorAll('.rz-slider-dots button'),i=0,timer,paused=false;
 function go(n){i=(n+sl.length)%sl.length;t.scrollTo({left:sl[i].offsetLeft-t.offsetLeft,behavior:'smooth'});}
 function mark(){var w=t.clientWidth||1,n=Math.round(t.scrollLeft/w);if(n!==i||true){i=Math.max(0,Math.min(sl.length-1,n));}d.forEach(function(b,k){k===i?b.setAttribute('aria-current','true'):b.removeAttribute('aria-current');});}
 t.addEventListener('scroll',function(){clearTimeout(t._m);t._m=setTimeout(mark,60);},{passive:true});
 s.querySelector('.rz-prev').onclick=function(){go(i-1);};
 s.querySelector('.rz-next').onclick=function(){go(i+1);};
 d.forEach(function(b,k){b.onclick=function(){go(k);};});
 if(window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 function start(){stop();timer=setInterval(function(){if(!paused&&!document.hidden)go(i+1);},5000);}
 function stop(){clearInterval(timer);}
 ['mouseenter','touchstart','focusin'].forEach(function(e){s.addEventListener(e,function(){paused=true;},{passive:true});});
 ['mouseleave','touchend','focusout'].forEach(function(e){s.addEventListener(e,function(){paused=false;},{passive:true});});
 start();
});
})();
</script>
	<?php
}
