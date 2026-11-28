<?php
// Public presentation only. Never reads private configuration or starts a session.
if (!defined('RUETHIES_PUBLIC_RENDER')) { http_response_code(404); exit; }
const PROFILE_PAGES = [
  '/menu/'=>['Menu Ruethies Patisserie','Ruethies Patisserie Menu'],
  '/tentang-kami/'=>['Cerita di balik Ruethies','The story behind Ruethies'],
  '/hubungi-kami/'=>['Kunjungi & hubungi Ruethies','Visit & contact Ruethies'],
  '/cara-pesan/'=>['Cara pesan di Ruethies','How to order at Ruethies'],
];
function profile_text(string $id,string $en,string $tag='span',string $attributes=''): string {
  return '<'.$tag.' data-id="'.catalog_escape($id).'" data-en="'.catalog_escape($en).'"'.$attributes.'>'.catalog_escape($id).'</'.$tag.'>';
}
function profile_wa(?array $item=null): string {
  $message=$item?implode("\n",['Halo Ruethies Patisserie! Saya ingin memesan '.$item['id']['n'].'.','Produk: '.CATALOG_ORIGIN.catalog_path($item),'Mohon konfirmasi ketersediaan dan harga.']):'Halo Ruethies Patisserie! Saya ingin bertanya tentang menu dan pemesanan.';
  return 'https://wa.me/6285139281257?text='.rawurlencode($message);
}
function profile_link(string $url,string $id,string $en,string $class='rp-link',bool $external=false): string {
  return '<a class="'.$class.'" href="'.catalog_escape($url).'"'.($external?' target="_blank" rel="noopener"':'').($url===profile_wa()?' data-general-wa':'').'>'.profile_text($id,$en).'</a>';
}
function profile_public(array $items): array {return array_values(array_filter($items,fn($m)=>($m['available']??true)!==false));}
// Optional editorial content must never interrupt the catalogue or ordering pages.
function profile_articles(): array {
  static $published=null;if($published!==null)return $published;
  $published=[];if(!is_file(__DIR__.'/articles-public.php'))return $published;
  try{require_once __DIR__.'/articles-public.php';$published=article_published(article_read());}
  catch(Throwable $e){error_log('Ruethies: artikel tambahan sementara tidak tersedia.');}
  return $published;
}
function profile_article_section(array $rows,bool $home=false): string {
  if(!$rows)return '';
  $html='<section class="'.($home?'container ':'').'rp-section rp-editorial" aria-labelledby="rp-editorial-title"><div class="rp-section-heading"><div>'.profile_text('ARTIKEL RUETHIES','RUETHIES ARTICLES','p',' class="rp-kicker"').'<h2 id="rp-editorial-title">'.profile_text($home?'Dari dapur Ruethies':'Baca juga',$home?'From the Ruethies kitchen':'Read also').'</h2></div>'.profile_link('/artikel/','Lihat semua artikel →','Explore all articles →').'</div><div class="rp-grid">';
  foreach(array_slice(article_groups($rows),0,3)as$group)$html.=article_group_card($group,true,'h3');
  return $html.'</div></section>';
}
function profile_has_snack(array $items): bool {foreach($items as $m)if(($m['slug']??'')==='snackbox'&&($m['available']??true)!==false)return true;return false;}
function profile_picture(array $item,bool $eager=false,bool $full=false): string {
  $html=$full?seo_detail_picture($item,$item['img'],$eager):seo_picture($item,$eager);
  return preg_replace('/<img /','<img data-alt-id="'.catalog_escape($item['id']['n']).'" data-alt-en="'.catalog_escape($item['en']['n']??$item['id']['n']).'" ',$html,1);
}
function profile_card(array $m): string {
  $url=catalog_path($m);$en=$m['en']??$m['id'];
  return '<article class="rp-card" data-product-uid="'.catalog_escape($m['uid']??catalog_path($m)).'"><a class="rp-card-photo" href="'.$url.'">'.profile_picture($m).'</a><div class="rp-card-content">'.profile_text(catalog_categories()[$m['cat']],catalog_category_label($m['cat'],'en'),'p',' class="rp-kicker"').'<h3><a href="'.$url.'">'.profile_text($m['id']['n'],$en['n']).'</a></h3>'.profile_text($m['id']['d'],$en['d'],'p',' class="rp-muted"').profile_text('Tanyakan harga dan ketersediaan','Ask about prices and availability','p',' class="rp-price-note"').(!empty($m['variants_enabled'])?profile_text(implode(' · ',array_column(array_column($m['variants'],'id'),'n')),implode(' · ',array_column(array_column($m['variants'],'en'),'n')),'p',' class="rp-variant-list rp-muted"'):'').profile_link($url,!empty($m['variants_enabled'])?'Lihat pilihan →':'Lihat detail →',!empty($m['variants_enabled'])?'View options →':'View details →').'</div></article>';
}
function profile_steps(bool $interactive=false): string {
  $rows=[['Pilih sajian','Choose your treats','Jelajahi menu dan tentukan sajian yang Anda inginkan.','Explore the menu and choose your treats.'],['Sampaikan kebutuhan','Share your plans','Kirim jumlah, tanggal kebutuhan, dan catatan melalui WhatsApp.','Share the quantity, date and any notes on WhatsApp.'],['Konfirmasi bersama kami','Confirm with our team','Tim Ruethies membantu memastikan pilihan, harga, dan cara menerima pesanan.','Our team helps confirm selections, prices and how to receive your order.']];
  if($interactive){
    $html='<div class="ow-story" data-order-story data-active-step="1"><div class="ow-sticky">'.profile_order_card().'<div class="ow-progress" aria-hidden="true"><span data-progress-step="1">01</span><i></i><span data-progress-step="2">02</span><i></i><span data-progress-step="3">03</span></div></div><ol class="ow-steps">';
    foreach($rows as$i=>$r)$html.='<li class="ow-step" data-order-step="'.($i+1).'"><div class="ow-mobile-card">'.profile_order_card($i+1).'</div><div class="ow-copy"><span class="ow-step-number" aria-hidden="true">0'.($i+1).'</span><h3>'.profile_text($r[0],$r[1]).'</h3>'.profile_text($r[2],$r[3],'p').'</div></li>';
    return $html.'</ol></div>';
  }
  $html='<ol class="rp-steps">';foreach($rows as$i=>$r)$html.='<li><span class="rp-step-number">0'.($i+1).'</span><h3>'.profile_text($r[0],$r[1]).'</h3>'.profile_text($r[2],$r[3],'p').'</li>';return $html.'</ol>';
}
// Decorative example only; ordering links and customer-facing instructions stay unchanged.
function profile_order_card(int $only=0): string {
  $check='<svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="m5 12 4 4L19 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  $labels=[['Langkah 1 · Pilih','Step 1 · Choose'],['Langkah 2 · Pesan','Step 2 · Order'],['Langkah 3 · Konfirmasi','Step 3 · Confirm']];
  $html='<div class="ow-card"'.($only?' data-card-step="'.$only.'"':'').' aria-hidden="true"><div class="ow-card-top"><div class="ow-status">';
  foreach($labels as$i=>$label)if(!$only||$only===$i+1)$html.='<span class="ow-status-label" data-visual-step="'.($i+1).'">'.profile_text(...$label).'</span>';
  $html.='</div><span class="ow-card-brand">Ruethies</span></div>';
  if(!$only||$only===1){
    $html.='<div class="ow-state ow-menu" data-visual-step="1"><p class="ow-card-heading">'.profile_text('Ada pilihan untuk setiap momen.','A treat for every occasion.').'</p><div class="ow-menu-pills">';
    foreach([['Brownies Cokelat','Chocolate Brownies'],['Pastel','Pastel'],['Kroket','Croquettes'],['Risol','Risol'],['Snack Box','Snack Box']]as$i=>$name)$html.='<span class="ow-menu-pill'.($i===4?' ow-selected':'').'">'.profile_text(...$name).($i===4?$check:'').'</span>';
    $html.='</div></div>';
  }
  if(!$only||$only===2)$html.='<div class="ow-state ow-message" data-visual-step="2"><div class="ow-chat-bubble ow-chat-out"><span class="ow-sender">'.profile_text('Anda','You').'</span>'.profile_text('Halo Ruethies, saya mau pesan 20 snack box untuk hari Sabtu.','Hello Ruethies, I would like to order 20 snack boxes for Saturday.','p',' class="ow-chat-text"').'<span class="ow-message-mark">'.$check.'</span></div></div>';
  if(!$only||$only===3)$html.='<div class="ow-state ow-confirm" data-visual-step="3"><div class="ow-chat-bubble"><span class="ow-sender">Ruethies Patisserie</span>'.profile_text('Siap kak, kami konfirmasi harga & ketersediaan ya.','Of course! We will confirm the price and availability.','p').'</div><div class="ow-confirm-seal">'.$check.'</div></div>';
  return $html.'<div class="ow-card-caption">'.profile_text('Ilustrasi alur pemesanan','Ordering flow illustration').'</div></div>';
}
function profile_faq(array $faq): string {
  $html='<div class="rp-faq">';foreach($faq as$i=>$f){$render=seo_faq_html([$f]);preg_match('~<p>(.*?)</p>~s',$render,$answer);$html.='<details><summary>'.profile_text($f['q'],$f['qe']??$f['q']).'</summary><div class="rp-faq-answer" data-faq="'.$i.'">'.($answer[1]??'').'</div></details>';}return $html.'</div>';
}
function profile_breadcrumb(string $id,string $en,bool $menu=false): string {
  return '<nav class="rp-breadcrumb" aria-label="Breadcrumb">'.profile_link('/','Beranda','Home').'<span aria-hidden="true">/</span>'.($menu?profile_link('/menu/','Menu','Menu').'<span aria-hidden="true">/</span>':'').profile_text($id,$en,'span',' aria-current="page"').'</nav>';
}
function profile_shell(string $template,string $body,string $path,string $title,string $description,string $image,array $schemas,array $snapshot=[],bool $noindex=false): string {
  [$title,$description]=seo_page_metadata($path,$title,$description,$snapshot);
  $language=($snapshot['articleLang']??'id')==='en'?'en':'id';
  $schemas=seo_entity_schemas($schemas,$path,$title,$language);
  $prepared=seo_head($template,$title,$description,$path,$image,$schemas);preg_match('~<head>(.*?)</head>~s',$prepared,$head);
  if(!isset($head[1]))throw new RuntimeException('Template tidak lengkap.');
  $head=preg_replace('~<script src="[^\"]+"[^>]*></script>|<link rel="preload"[^>]*>~','',$head[1]);
  $head=preg_replace('~href="styles\.css\?[^\"]+"~','href="/styles.css?v=profile-faq-consistency-20261117"',$head);
  $head.='<meta property="og:locale" content="'.($language==='en'?'en_US':'id_ID').'">';
  if(isset($snapshot['articleTitle']))$head=preg_replace('~<meta property="og:type"[^>]*>~','<meta property="og:type" content="article">',$head);
  if(!$noindex&&isset($snapshot['articleTranslations'])&&count($snapshot['articleTranslations'])>1){
    foreach($snapshot['articleTranslations']as$lang=>$url)if(in_array($lang,['id','en'],true)&&preg_match('~\A/artikel/[a-z0-9]+(?:-[a-z0-9]+)*/\z~D',$url))$head.='<link rel="alternate" hreflang="'.$lang.'" href="'.CATALOG_ORIGIN.catalog_escape($url).'">';
  }
  if($noindex)$head=preg_replace('~<meta name="robots"[^>]*>~','<meta name="robots" content="noindex, follow">',$head);
  $head.='<link rel="stylesheet" href="/profile.css?v=flavour-list-20261129"><script src="/carousel.js?v=variants-20261124" defer></script><script src="/profile.js?v=seo-language-20261124" defer></script>';
  if(!empty($snapshot['articlePage']))$head.='<link rel="stylesheet" href="/articles.css?v=spacing-20261118"><script src="/articles.js?v=article-language-20261124" defer></script>';
  if(str_contains($body,'data-article-group=')||str_contains($body,'id="article-list-region"'))$head.='<script src="/article-cards.js?v=article-language-20261124" defer></script>';
  if($path==='/')$head.='<link rel="stylesheet" href="/order-story.css?v=spacing-20261118"><script src="/order-story.js?v=spacing-20261118" defer></script>';
  $head.='<script src="/mobile-motion.js?v=20261116" defer></script><link rel="stylesheet" href="/mobile-header.css?v=20261116"><script src="/mobile-header.js?v=20261116" defer></script>';
  $head.='<link rel="stylesheet" href="/mobile-whatsapp.css?v=20261116"><script src="/mobile-whatsapp.js?v=20261116" defer></script>';
  if($path==='/')$head.='<link rel="stylesheet" href="/mobile-reading.css?v=blue-cream-20261118"><script src="/mobile-reading.js?v=20261116" defer></script>';
  if($path==='/')$head.='<link rel="stylesheet" href="/mobile-favourites.css?v=20261116"><script src="/mobile-favourites.js?v=20261116" defer></script>';
  $head.='<link rel="stylesheet" href="/mobile-hours.css?v=pin-20261124"><script src="/mobile-hours.js?v=20261116" defer></script>';
  if($path==='/')$head.='<link rel="stylesheet" href="/mobile-category-stack.css?v=spacing-20261118"><script src="/mobile-category-stack.js?v=20261116" defer></script>';
  if($path==='/')$head.='<link rel="stylesheet" href="/mobile-section-themes.css?v=blue-cream-20261118">';
  if(isset($snapshot['product']))$head.='<link rel="stylesheet" href="/mobile-quantity.css?v=20261116"><script src="/mobile-quantity.js?v=20261116" defer></script>';
  if($path==='/menu/')$head.='<link rel="stylesheet" href="/mobile-catalog-filter.css?v=20261116"><script src="/mobile-catalog-filter.js?v=20261116" defer></script>';
  $nav=['/menu/'=>['Menu','Menu'],'/snack-box-cikarang/'=>['Snack Box','Snack Box'],'/tentang-kami/'=>['Tentang Kami','About'],'/hubungi-kami/'=>['Lokasi','Visit']];
  $links='';foreach($nav as$url=>$words){if($url==='/snack-box-cikarang/'&&($snapshot['hasSnackBox']??true)===false)continue;$active=$path===$url||($url==='/menu/'&&str_starts_with($path,'/menu/'));$links.='<a href="'.$url.'"'.($active?' aria-current="page"':'').'>'.profile_text(...$words).'</a>';}
  $wa=profile_wa();$header='<a class="rp-skip" href="#home">'.profile_text('Langsung ke konten','Skip to content').'</a><header class="rp-header"><div class="container rp-header-inner"><a class="rp-brand" href="/" aria-label="Ruethies Patisserie — Beranda"><span class="rp-brand-mark" aria-hidden="true"></span></a><nav class="rp-desktop-nav" aria-label="Navigasi utama">'.$links.'</nav><div class="rp-header-actions"><div class="rp-languages" role="group" aria-label="Bahasa"><button type="button" data-language="id" aria-pressed="true" disabled>ID</button><button type="button" data-language="en" aria-pressed="false" disabled>EN</button></div>'.profile_link($wa,'Pesan sekarang','Order now','rp-button rp-header-order',true).'<button type="button" class="rp-burger" id="rp-burger" aria-expanded="false" aria-controls="rp-mobile-menu" aria-label="Buka navigasi" hidden><span class="rp-burger-icon" aria-hidden="true"><span></span><span></span></span></button></div></div><nav class="rp-mobile-menu container" id="rp-mobile-menu" aria-label="Navigasi mobile"><p class="rp-mobile-heading">'.profile_text('JELAJAHI RUETHIES','EXPLORE RUETHIES').'</p><div class="rp-mobile-links"><a href="/"'.($path==='/'?' aria-current="page"':'').'>'.profile_text('Beranda','Home').'</a>'.$links.profile_link('/cara-pesan/','Cara Pesan & FAQ','Ordering & FAQ','').'</div><div class="rp-mobile-contact">'.profile_link($wa,'Pesan melalui WhatsApp →','Order on WhatsApp →','rp-button',true).'</div></nav></header>';
  $footer='<footer class="rp-footer"><div class="container rp-footer-grid"><div><a class="rp-footer-brand" href="/">Ruethies Patisserie</a><p>#MadeWithDelicacy</p>'.profile_text('Kue, kudapan & snack box di Lippo Cikarang.','Cakes, treats & snack boxes in Lippo Cikarang.','p').'</div><nav aria-label="Navigasi footer">'.$links.(profile_articles()?profile_link('/artikel/','Artikel','Articles'):'').profile_link('/cara-pesan/','Cara Pesan & FAQ','Ordering & FAQ').profile_link('/cara-pesan/#ketentuan','Ketentuan pemesanan','Ordering information').'</nav><div><p>Ruko The Neo Patio East No. 51<br>Lippo Cikarang, Cikarang Selatan</p><p>'.profile_text('Setiap hari · 07.00–21.00 WIB','Daily · 7 AM–9 PM WIB').'</p><a href="mailto:info@ruethiespatisserie.com">info@ruethiespatisserie.com</a><br>'.profile_link($wa,'WhatsApp 0851-3928-1257','WhatsApp 0851-3928-1257','',true).'</div></div><div class="container rp-copyright">© '.date('Y').' Ruethies Patisserie</div></footer>';
  $sticky='<nav class="rp-sticky" aria-label="Pemesanan cepat">'.profile_link('/menu/','Lihat menu','Explore menu').'<a class="rp-button" href="'.catalog_escape(isset($snapshot['product'])?profile_wa($snapshot['product']):$wa).'" target="_blank" rel="noopener" data-order-link>'.profile_text('WhatsApp →','WhatsApp →').'</a></nav>';
  if($language==='en')$header=str_replace(['data-language="id" aria-pressed="true"','data-language="en" aria-pressed="false"'],['data-language="id" aria-pressed="false"','data-language="en" aria-pressed="true"'],$header);
  return seo_localized_labels(seo_assets('<!doctype html><html lang="'.$language.'"><head>'.$head.'</head><body class="profile-site">'.$header.$body.$footer.$sticky.'<script type="application/json" id="profile-data">'.catalog_json($snapshot+['path'=>$path,'canonical'=>CATALOG_ORIGIN.$path]).'</script></body></html>'),$language);
}
function profile_home(string $template,array $items,array $faq): string {
  $public=profile_public($items);$chosen=array_slice(array_values(array_filter($public,fn($m)=>!empty($m['signature']))),0,3);if(!$chosen)$chosen=array_slice($public,0,3);
  $body='<main id="home"><section class="container rp-hero"><div>'.profile_text('PATISSERIE · LIPPO CIKARANG','PATISSERIE · LIPPO CIKARANG','p',' class="rp-kicker"').'<h1>'.profile_text('Kue & snack box untuk momen Anda di Cikarang','Cakes & snack boxes for your moments in Cikarang').'</h1>'.profile_text('Ruethies Patisserie, toko kue di Lippo Cikarang dengan pilihan kue klasik, jajanan pasar, camilan gurih, dan snack box. Lihat menu dan diskusikan kebutuhan Anda melalui WhatsApp.','Ruethies Patisserie is a cake shop in Lippo Cikarang offering classic cakes, Indonesian treats, savoury snacks and snack boxes. Explore the menu and discuss your needs on WhatsApp.','p',' class="rp-lead"').'<div class="rp-actions">'.profile_link('/menu/','Lihat menu & pesan','Explore menu & order','rp-button').(profile_has_snack($items)?profile_link('/snack-box-cikarang/','Pesan snack box','Explore snack boxes','rp-button rp-button-outline'):'').'</div><p class="rp-hero-meta">Lippo Cikarang <span aria-hidden="true">·</span> '.profile_text('Setiap hari · 07.00–21.00 WIB','Daily · 7 AM–9 PM WIB').'</p></div><div class="rp-hero-photo"><img src="/images/hero-marble-cake.webp" width="880" height="1100" fetchpriority="high" decoding="async" alt="Marble Cake Ruethies Patisserie"><span class="rp-photo-note">#MadeWithDelicacy</span></div></section><section class="container rp-section" id="menu"><div class="rp-section-head">'.profile_text('PILIHAN UNTUK MOMEN ANDA','SOMETHING FOR YOUR MOMENT','p',' class="rp-kicker"').'<h2>'.profile_text('Manis, gurih, untuk berbagi.','Sweet, savoury, made to share.').'</h2></div><div class="rp-categories">';
  foreach(catalog_categories('id',$items) as$cat=>$label)$body.=profile_link('/menu/?kategori='.$cat,$label,catalog_category_label($cat,'en'),'rp-category');
  $body.='</div></section><section class="container rp-section"><div class="rp-section-heading"><div>'.profile_text('KENALI PILIHAN RUETHIES','EXPLORE RUETHIES','p',' class="rp-kicker"').'<h2>'.profile_text('Sajian pilihan kami','A few favourites').'</h2></div>'.profile_link('/menu/','Lihat seluruh menu →','Explore all menu items →').'</div><div class="rp-grid ma-favourites" data-mobile-favourites>'.implode('',array_map('profile_card',$chosen)).'</div><div class="ma-favourite-dots" data-favourite-dots></div></section><section class="rp-tinted" id="info"><div class="container rp-section"><h2>'.profile_text('Pesan dalam tiga langkah','Order in three steps').'</h2>'.profile_steps(true).'</div></section><section class="container rp-section rp-story" id="atmosphere"><div class="rp-story-photo">'.profile_picture(['img'=>'images/menu/snackbox.jpg','id'=>['n'=>'Snackbox dan kemasan Ruethies'],'en'=>['n'=>'Ruethies snack boxes and packaging']]).'</div><div>'.profile_text('TENTANG RUETHIES','ABOUT RUETHIES','p',' class="rp-kicker"').'<h2>'.profile_text('Untuk dinikmati bersama.','For moments shared.').'</h2>'.profile_text('Dari kue klasik hingga camilan gurih dan snack box, Ruethies Patisserie hadir di Lippo Cikarang dengan pilihan sajian untuk momen Anda.','From classic cakes to savoury bites and snack boxes, Ruethies Patisserie offers a selection of treats in Lippo Cikarang.','p').profile_link('/tentang-kami/','Kenali Ruethies →','Get to know Ruethies →').'</div></section><section class="rp-location-teaser" id="visit"><div class="container rp-section"><div><p class="rp-kicker">LIPPO CIKARANG</p><h2>'.profile_text('Temukan kami di No. 51','Find us at No. 51').'</h2><p>Ruko The Neo Patio East No. 51<br>Lippo Cikarang, Cikarang Selatan</p>'.profile_text('Setiap hari · 07.00–21.00 WIB','Daily · 7 AM–9 PM WIB','p',' data-live-hours').'</div>'.profile_link('/hubungi-kami/','Lihat lokasi & kontak →','Location & contact →','rp-button rp-button-outline').'</div></section></main>';
  $body=str_replace('<section class="rp-location-teaser"',profile_article_section(profile_articles(),true).'<section class="rp-location-teaser"',$body);
  $body=str_replace('</main>','<section class="container rp-section" id="faq"><div class="rp-section-heading"><div>'.profile_text('SEBELUM MEMESAN','BEFORE ORDERING','p',' class="rp-kicker"').'<h2>'.profile_text('Pertanyaan yang sering diajukan','Frequently asked questions').'</h2></div>'.profile_link('/cara-pesan/','Lihat cara pesan →','How to order →').'</div>'.profile_faq($faq).'</section></main>',$body);
  // Shared blue introduction and public animation hooks.
  $body=str_replace('id="atmosphere"','id="atmosphere" data-theme="blue"',$body);
  return profile_shell($template,$body,'/','Toko Kue & Snack Box Lippo Cikarang | Ruethies Patisserie','Toko kue di Lippo Cikarang dengan pilihan kue, jajanan pasar, camilan gurih dan snack box. Lihat menu Ruethies dan tanyakan pemesanan via WhatsApp.','images/menu/snackbox.jpg',[seo_business($template),['@context'=>'https://schema.org','@type'=>'WebSite','name'=>'Ruethies Patisserie','url'=>CATALOG_ORIGIN.'/','inLanguage'=>'id'],seo_faq_schema($faq)],['hasSnackBox'=>profile_has_snack($items),'faq'=>$faq]);
}
function profile_catalog(string $template,array $items,array $query): string {
  $cat=is_string($query['kategori']??null)&&isset(catalog_categories()[$query['kategori']])?$query['kategori']:'';$q=is_string($query['q']??null)?mb_substr(trim($query['q']),0,100):'';
  $public=profile_public($items);$visible=array_values(array_filter($public,fn($m)=>($cat===''||$m['cat']===$cat)&&($q===''||mb_stripos($m['id']['n'].' '.$m['id']['d'].' '.($m['en']['n']??'').' '.($m['en']['d']??''),$q)!==false)));
  $body='<main id="home" class="container rp-page">'.profile_breadcrumb('Menu','Menu').'<header class="rp-page-title">'.profile_text('PILIH SAJIAN ANDA','CHOOSE YOUR TREATS','p',' class="rp-kicker"').'<h1>'.profile_text('Menu Kue & Camilan di Cikarang','Cakes & Snacks Menu in Cikarang').'</h1>'.profile_text('Jelajahi kue, jajanan pasar, camilan gurih, snack box, dan platter Ruethies di Lippo Cikarang. Pilih sajian melalui foto, lalu tanyakan harga dan ketersediaannya.','Explore Ruethies cakes, Indonesian treats, savoury snacks, snack boxes and platters in Lippo Cikarang. Browse the photos, then ask about prices and availability.','p',' class="rp-lead"').'</header><nav class="rp-filter" aria-label="Kategori menu">';
  foreach([''=>'Semua']+catalog_categories('id',$items) as$key=>$label){$params=array_filter(['kategori'=>$key,'q'=>$q],fn($v)=>$v!=='');$body.='<a href="/menu/'.($params?'?'.catalog_escape(http_build_query($params)):'').'"'.($cat===$key?' aria-current="true"':'').'>'.profile_text($label,$key===''?'All':catalog_category_label($key,'en')).'</a>';}
  $body.='</nav><form class="rp-search" method="get" action="/menu/"><input type="hidden" name="kategori" value="'.catalog_escape($cat).'"><label for="rp-search">'.profile_text('Cari sajian','Search treats').'</label><input id="rp-search" name="q" type="search" maxlength="100" value="'.catalog_escape($q).'" placeholder="Brownies, pastel, snackbox…"><button class="rp-button" type="submit">'.profile_text('Cari','Search').'</button></form><p id="catalog-filter-status" class="mc-filter-status" role="status" aria-live="polite" aria-atomic="true"></p><div class="rp-grid rp-catalog-grid" id="rp-catalog">'.implode('',array_map('profile_card',$visible)).'</div>';
  if(!$visible)$body.=profile_text('Belum ada sajian yang sesuai. Coba kata lain atau kategori Semua.','No matching treats. Try another search or choose All.','p',' class="rp-empty"');
  if(profile_has_snack($items)){
    $body.='<aside class="rp-catalog-aside"><h2>'.profile_text('Snack box atau platter untuk acara Anda','Snack boxes or platters for your occasion').'</h2>'.profile_text('Untuk kebutuhan dalam kotak atau sajian bersama, lihat referensi foto lalu diskusikan jumlah dan tanggal kebutuhan dengan tim Ruethies.','For individually boxed or shared treats, browse the reference photos and discuss quantities and dates with our team.','p').profile_link('/snack-box-cikarang/','Pilihan snack box di Cikarang →','Explore snack boxes in Cikarang →');
    foreach($public as$option)if($option['slug']==='platter'){$body.='<p>'.profile_link(catalog_path($option),'Lihat platter untuk berbagi →','Explore platters for sharing →').'</p>';break;}
    $body.='</aside>';
  }
  $body.='</main>';
  return profile_shell($template,$body,'/menu/','Menu Kue & Snack Box Cikarang | Ruethies Patisserie','Jelajahi kue, camilan gurih, snack box dan platter Ruethies Patisserie di Lippo Cikarang. Tanyakan pilihan serta harga melalui WhatsApp.','images/menu/snackbox.jpg',[seo_business($template),seo_menu_schema($visible)],['hasSnackBox'=>profile_has_snack($items)],$q!==''||$cat!=='');
}
// Shorten a repeated product prefix for display only; stored names and WhatsApp stay intact.
function profile_variant_label(string $name,string $product): string {
  $product=trim($product);if($product==='')return $name;
  $short=preg_replace('~^'.preg_quote($product,'~').'(?:\\s+Cake)?[\\s:–—-]+~iu','',trim($name));
  return is_string($short)&&trim($short)!==''?trim($short):$name;
}
function profile_variants(array $m): string {
  if(empty($m['variants_enabled'])||empty($m['variants']))return '';
  $html='<fieldset class="rp-variants" id="product-variants"><legend>'.profile_text('Pilih rasa / varian','Choose a flavour / variant').'</legend><p class="rp-muted" id="variant-prompt">'.profile_text('Pilih rasa untuk melanjutkan.','Choose a flavour to continue.').'</p><div class="rp-variant-options">';
  foreach($m['variants']as$v){
    $id='variant-'.$v['uid'];$message=implode("\n",['Halo Ruethies Patisserie! Saya ingin memesan '.$m['id']['n'].'.','Varian: '.$v['id']['n'],'Produk: '.CATALOG_ORIGIN.catalog_path($m),'Mohon konfirmasi ketersediaan dan harga.']);
    $html.='<div class="rp-variant-option"><label for="'.$id.'"><input id="'.$id.'" type="radio" name="product_variant" value="'.$v['uid'].'">'.profile_text(profile_variant_label($v['id']['n'],$m['id']['n']),profile_variant_label($v['en']['n']?:$v['id']['n'],$m['en']['n']??$m['id']['n'])).'</label><p class="rp-variant-description">'.profile_text($v['id']['d'],$v['en']['d']?:$v['id']['d']).'</p><a class="rp-variant-fallback rp-link" href="https://wa.me/6285139281257?text='.rawurlencode($message).'" target="_blank" rel="noopener">'.profile_text('Tanyakan varian ini →','Ask about this variant →').'</a></div>';
  }
  return $html.'</div><p id="variant-description" aria-live="polite"></p><noscript><p>Sampaikan jumlah dan tanggal lewat tautan WhatsApp pada varian yang Anda inginkan.</p></noscript></fieldset>';
}
function profile_variant_photos(array $m): string {
  if(empty($m['variants_enabled']))return '';
  $html='<div id="variant-photo" hidden></div>';
  foreach($m['variants']as$v){$photo=$v['img']?:$m['img'];$item=$m;$item['id']['n']=$m['id']['n'].' · '.$v['id']['n'];$item['en']['n']=($m['en']['n']??$m['id']['n']).' · '.($v['en']['n']?:$v['id']['n']);
    $html.='<template id="variant-photo-'.$v['uid'].'">'.seo_detail_picture($item,$photo,true).'</template>';
  }
  return $html;
}
function profile_form(array $m): string {
  return '<section class="rp-order" id="pesan"><h2>'.profile_text(!empty($m['variants_enabled'])?'Pilih rasa favorit Anda':'Rencanakan pesanan Anda',!empty($m['variants_enabled'])?'Choose your favourite flavour':'Plan your order').'</h2>'.profile_variants($m).'<div class="rp-order-fields" hidden><div class="rp-order-grid"><label for="order-quantity">'.profile_text('Jumlah','Quantity').'<input id="order-quantity" type="number" min="1" max="999" step="1" value="1" inputmode="numeric" required></label><label for="order-date">'.profile_text('Tanggal kebutuhan (opsional)','Date needed (optional)').'<input id="order-date" type="date"></label></div><label for="order-note">'.profile_text('Catatan / pilihan varian (opsional)','Notes / variant preferences (optional)').'<textarea id="order-note" rows="3" maxlength="500"></textarea></label></div><a class="rp-button" id="order-whatsapp" href="'.catalog_escape(profile_wa($m)).'" target="_blank" rel="noopener">'.profile_text('Lanjutkan via WhatsApp →','Continue on WhatsApp →').'</a>'.profile_text('Pilihan, harga, minimum pesanan, waktu persiapan, serta pengambilan atau pengantaran dikonfirmasi bersama tim Ruethies.','Confirm selections, prices, minimum quantities, preparation time, pickup or delivery with our team.','p',' class="rp-order-note"').'<noscript><p>Sampaikan jumlah, tanggal kebutuhan, dan catatan melalui chat WhatsApp.</p></noscript></section>';
}
// Ordering context complements, rather than replaces, the description managed by the CMS.
function profile_product_context(array $m): array {
  if($m['slug']==='snackbox')return [
    'heading'=>['Snack box untuk kebutuhan acara Anda','Snack boxes for your occasion'],
    'body'=>['Sedang menyiapkan snack box untuk rapat kantor, arisan, atau pertemuan di Cikarang? Gunakan foto sebagai referensi, lalu sampaikan jumlah kotak, tanggal kebutuhan, dan pilihan sajian. Isi paket, harga, serta pengambilan atau pengantaran perlu dikonfirmasi bersama tim Ruethies.','Planning snack boxes for a meeting or gathering in Cikarang? Use the photos as a reference and share the number of boxes, date and preferences. Confirm the contents, prices, pickup or delivery with our team.'],
    'description'=>'Pesan snack box di Lippo Cikarang. Lihat foto Ruethies, lalu tanyakan pilihan isi, harga, jumlah kotak dan tanggal kebutuhan melalui WhatsApp.',
  ];
  if($m['slug']==='platter')return [
    'heading'=>['Platter untuk sajian bersama','Platters for sharing'],
    'body'=>['Platter menyajikan kudapan dalam satu wadah untuk dinikmati bersama. Untuk kebutuhan di Cikarang, sampaikan jumlah tamu, tanggal, dan pilihan yang Anda inginkan. Konfirmasikan isi, porsi, harga, serta cara menerima pesanan melalui WhatsApp.','A platter presents snacks together for sharing. For your plans in Cikarang, share the guest count, date and preferences. Confirm the contents, portions, prices and receiving arrangements on WhatsApp.'],
    'description'=>'Platter Ruethies di Lippo Cikarang untuk sajian bersama. Lihat foto dan tanyakan isi, porsi, harga serta pemesanan melalui WhatsApp.',
  ];
  return ['heading'=>['Pemesanan di Lippo Cikarang','Ordering in Lippo Cikarang'],'body'=>[
    'Tertarik memesan '.$m['id']['n'].' di Cikarang? Sampaikan jumlah dan tanggal kebutuhan melalui WhatsApp. Tim Ruethies membantu mengonfirmasi pilihan, ketersediaan, harga, dan cara menerima pesanan.',
    'Interested in ordering '.($m['en']['n']??$m['id']['n']).' in Cikarang? Share the quantity and date on WhatsApp. Our team helps confirm selections, availability, prices and how to receive your order.'
  ]];
}
function profile_product(string $template,array $m,array $items): string {
  $snack=$m['slug']==='snackbox';$package=$snack||$m['slug']==='platter';$name=$m['id']['n'];$en=$m['en']??$m['id'];$heading=$snack?'Snack Box di Cikarang':$name.' di Cikarang';$english=$snack?'Snack Boxes in Cikarang':$en['n'].' in Cikarang';$path=catalog_path($m);
  $photos=array_slice(array_values(array_unique(array_filter(array_merge([$m['img']],$m['detail_images']??[])))),0,3);
  $photoHtml=seo_product_photos($m,$photos,count($photos)>1);$context=profile_product_context($m);
  $faq=[['q'=>'Bagaimana cara memesan '.$name.'?','a'=>'Hubungi WhatsApp 0851-3928-1257. Sampaikan produk, jumlah dan tanggal kebutuhan, lalu konfirmasikan ketersediaan serta harga.','qe'=>'How can I order '.$en['n'].'?','ae'=>'Contact us on WhatsApp at 0851-3928-1257. Share the product, quantity and date, then confirm availability and prices.'],['q'=>'Bagaimana dengan harga dan ketentuan pemesanan?','a'=>'Pilihan isi, ukuran, harga, minimum pesanan, waktu persiapan, serta pengambilan atau pengantaran dikonfirmasi melalui WhatsApp.','qe'=>'What are the prices and ordering terms?','ae'=>'Confirm selections, sizes, prices, minimum quantities, preparation time, pickup or delivery on WhatsApp.']];
  if($package)$faq[]=['q'=>'Di mana lokasi Ruethies Patisserie?','a'=>'Ruethies Patisserie berada di Ruko The Neo Patio East No. 51, Lippo Cikarang, Cikarang Selatan. Jam buka setiap hari 07.00–21.00 WIB. Konfirmasikan waktu pengambilan pesanan melalui WhatsApp.','qe'=>'Where is Ruethies Patisserie located?','ae'=>'Visit Ruko The Neo Patio East No. 51, Lippo Cikarang, Cikarang Selatan. Open daily from 7 AM to 9 PM WIB. Confirm your order pickup time on WhatsApp.'];
  $body='<main id="home" class="container rp-page">'.profile_breadcrumb($package?$heading:$name,$package?$english:$en['n'],!$package).'<section class="rp-product-intro"><div class="rp-product-gallery"><div id="product-default-photos">'.$photoHtml.'</div>'.profile_variant_photos($m).'</div><div class="rp-product-info">'.'<p class="rp-kicker">'.profile_link('/menu/?kategori='.rawurlencode($m['cat']),catalog_categories()[$m['cat']],catalog_category_label($m['cat'],'en'),'').'</p><h1>'.profile_text($heading,$english).'</h1>'.profile_text($m['id']['d'],$en['d'],'p',' class="rp-lead"').profile_form($m).'</div></section><section class="rp-section rp-product-details"><div><h2>'.profile_text('Tentang sajian ini','About this treat').'</h2><div id="rp-product-detail">'.seo_paragraphs(catalog_detail($m,'id')).'</div></div><div class="rp-product-help"><h2>'.profile_text(...$context['heading']).'</h2>'.profile_text($context['body'][0],$context['body'][1],'p').profile_link('/cara-pesan/','Lihat cara pesan →','How to order →').'<p>'.profile_link('/hubungi-kami/','Lokasi toko di Lippo Cikarang →','Shop location in Lippo Cikarang →').'</p>'.'</div></section><section class="rp-section"><h2>'.profile_text('Sebelum memesan','Before ordering').'</h2>'.profile_faq($faq).'</section>';
  $public=profile_public($items);
  if($package){$alternate=$snack?'platter':'snackbox';foreach($public as$r)if($r['slug']===$alternate){$body.='<aside class="product-alternative">'.profile_link(catalog_path($r),$snack?'Lihat pilihan Platter →':'Lihat pilihan Snackbox →',$snack?'Explore Platter options →':'Explore Snackbox options →').'</aside>';break;}}
  else{$related=array_values(array_filter($public,fn($r)=>$r['uid']!==$m['uid']));usort($related,fn($a,$b)=>(int)($b['cat']===$m['cat'])<=>(int)($a['cat']===$m['cat']));$body.='<section class="rp-section"><h2>'.profile_text('Temukan sajian lainnya','Explore more treats').'</h2><div class="rp-grid">'.implode('',array_map('profile_card',array_slice($related,0,3))).'</div></section>';}
  $publishedArticles=profile_articles();if($publishedArticles)$body.=profile_article_section(article_for_related_path($publishedArticles,$path));
  $body.='<p class="rp-back-catalog">'.profile_link('/menu/','Lihat seluruh menu →','Explore all menu items →').'</p></main>';
  $crumbs=[['@type'=>'ListItem','position'=>1,'name'=>'Beranda','item'=>CATALOG_ORIGIN.'/']];if(!$package)$crumbs[]=['@type'=>'ListItem','position'=>2,'name'=>'Menu','item'=>CATALOG_ORIGIN.'/menu/'];$crumbs[]=['@type'=>'ListItem','position'=>count($crumbs)+1,'name'=>$package?$heading:$name,'item'=>CATALOG_ORIGIN.$path];
  $schemas=[seo_business($template),['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$crumbs],['@context'=>'https://schema.org','@type'=>'WebPage','url'=>CATALOG_ORIGIN.$path,'name'=>$heading,'inLanguage'=>'id','mainEntity'=>['@type'=>'MenuItem','name'=>$name,'description'=>$m['id']['d'],'url'=>CATALOG_ORIGIN.$path,'image'=>array_map(fn($p)=>CATALOG_ORIGIN.'/'.$p,$photos)]],seo_faq_schema($faq)];
  return profile_shell($template,$body,$path,($snack?'Pesan Snack Box Cikarang':$heading).' | Ruethies Patisserie',($context['description']??mb_substr($m['id']['d'].' Ruethies Patisserie di Lippo Cikarang. Konfirmasikan harga dan pemesanan melalui WhatsApp.',0,170)),$m['img'],$schemas,['product'=>seo_interactive_product($m),'faq'=>$faq,'hasSnackBox'=>profile_has_snack($items)]);
}
function profile_information(string $template,string $path,array $faq,array $gallery=[],array $items=[]): string {
  [$title,$english]=PROFILE_PAGES[$path];$body='<main id="home" class="container rp-page">'.profile_breadcrumb($title,$english).'<header class="rp-page-title"><p class="rp-kicker">RUETHIES PATISSERIE</p><h1>'.profile_text($title,$english).'</h1></header>';
  $image='images/menu/snackbox.jpg';$schemas=[seo_business($template)];$snapshot=['hasSnackBox'=>profile_has_snack($items)];
  if($path==='/tentang-kami/'){
    $body.='<section class="rp-story rp-about-story"><div class="rp-story-photo">'.profile_picture(['img'=>$image,'id'=>['n'=>'Snackbox Ruethies'],'en'=>['n'=>'Ruethies snack boxes']],true).'</div><div><p class="rp-kicker">#MadeWithDelicacy</p><h2>'.profile_text('Sajian untuk momen bersama','Treats for shared moments').'</h2>'.profile_text('Ruethies Patisserie berada di Lippo Cikarang. Katalog kami mencakup kue klasik, camilan gurih, snack box, dan platter.','Ruethies Patisserie is based in Lippo Cikarang. Our catalogue includes classic cakes, savoury bites, snack boxes and platters.','p').profile_text('Kenali pilihan sajian melalui foto produk kami, lalu bicarakan jumlah dan tanggal kebutuhan bersama tim Ruethies melalui WhatsApp.','Explore our treats through product photos, then discuss quantities and dates with the Ruethies team on WhatsApp.','p').profile_link('/menu/','Jelajahi menu →','Explore the menu →','rp-button').'</div></section><section class="rp-section" id="galeri"><h2>'.profile_text('Galeri Ruethies','Ruethies Gallery').'</h2><div class="rp-gallery">';
    foreach($gallery as$i=>$a)$body.='<figure><a class="rp-gallery-photo" href="/'.catalog_escape($a['imgFull']??$a['img']).'" data-gallery-index="'.$i.'" aria-haspopup="dialog"><img src="/'.catalog_escape($a['img']).'" width="640" height="480" loading="lazy" decoding="async" alt="'.catalog_escape($a['id']['cap']).'"></a><figcaption>'.profile_text($a['id']['cap'],$a['en']['cap']??$a['id']['cap']).'</figcaption></figure>';
    $body.='</div></section><dialog id="rp-gallery-dialog" class="rp-gallery-dialog" aria-label="Galeri Ruethies"><button type="button" id="rp-gallery-close" aria-label="Tutup foto"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></button><img id="rp-gallery-image" width="1200" height="900" alt=""><p id="rp-gallery-caption"></p><div class="rp-gallery-controls"><button type="button" data-gallery-prev aria-label="Foto sebelumnya">‹</button><span id="rp-gallery-count"></span><button type="button" data-gallery-next aria-label="Foto berikutnya">›</button></div></dialog>';$snapshot['gallery']=$gallery;
  }elseif($path==='/hubungi-kami/'){
    $directions='https://www.google.com/maps/dir/?api=1&destination=-6.3443722,107.1490519';
    $body.='<section class="rp-contact-layout"><div><h2>Ruethies Patisserie</h2><address>Ruko The Neo Patio East No. 51<br>Lippo Cikarang, Cikarang Selatan<br>Kabupaten Bekasi, Jawa Barat 17530</address>'.profile_text('Setiap hari · 07.00–21.00 WIB','Daily · 7 AM–9 PM WIB','p').'<p>WhatsApp: <a href="https://wa.me/6285139281257" target="_blank" rel="noopener">0851-3928-1257</a><br>Email: <a href="mailto:info@ruethiespatisserie.com">info@ruethiespatisserie.com</a></p><div class="rp-actions">'.profile_link($directions,'Dapatkan rute →','Get directions →','rp-button rp-button-outline',true).profile_link(profile_wa(),'WhatsApp Ruethies','WhatsApp Ruethies','rp-button',true).'</div></div><div class="rp-map"><div id="rp-map-placeholder"><p class="rp-kicker">LIPPO CIKARANG · NO. 51</p><h2>'.profile_text('Sampai bertemu di Ruethies','See you at Ruethies').'</h2>'.profile_link($directions,'Buka petunjuk arah →','Open directions →','rp-link',true).'<button id="rp-map-load" class="rp-button rp-button-outline" type="button" hidden>'.profile_text('Tampilkan peta interaktif','Show interactive map').'</button></div><iframe id="rp-map-frame" width="600" height="400" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi Ruethies Patisserie" hidden></iframe></div></section><section class="rp-section rp-narrow"><h2>'.profile_text('Sebelum berkunjung','Before your visit').'</h2>'.profile_text('Untuk pengambilan pesanan, konfirmasikan tanggal dan waktu bersama tim Ruethies melalui WhatsApp sebelum datang.','For order pickup, confirm the date and time with our team on WhatsApp before visiting.','p').profile_link('/menu/','Lihat menu sebelum datang →','Explore the menu before visiting →').'</section>';
  }else{
    $body.='<section class="rp-section rp-first-section">'.profile_steps().'</section><section class="rp-section" id="ketentuan"><div class="rp-section-heading"><h2>'.profile_text('Sebelum mengonfirmasi pesanan','Before confirming your order').'</h2></div><div class="rp-order-info"><div><h3>'.profile_text('Pilihan & waktu kebutuhan','Selections & timing').'</h3>'.profile_text('Tanyakan ketersediaan, harga, minimum jumlah, serta waktu persiapan untuk produk yang Anda pilih.','Ask about availability, prices, minimum quantities and preparation time for your selected products.','p').'</div><div><h3>'.profile_text('Pengambilan & pengantaran','Pickup & delivery').'</h3>'.profile_text('Konfirmasikan cara menerima pesanan. Untuk pengantaran, tanyakan area layanan, biaya, dan ketentuannya melalui WhatsApp.','Confirm how you will receive the order. For delivery, ask about service areas, fees and terms on WhatsApp.','p').'</div><div><h3>'.profile_text('Perubahan & pesanan custom','Changes & custom orders').'</h3>'.profile_text('Sampaikan kebutuhan khusus sebelum konfirmasi. Tanyakan ketentuan perubahan dan pembatalan langsung kepada tim Ruethies.','Share special requests before confirming. Ask our team about changes and cancellation terms.','p').'</div></div></section><section class="rp-section"><h2>'.profile_text('Yang perlu Anda ketahui','Your questions, answered').'</h2>'.profile_faq($faq).'</section>'; $schemas[]=seo_faq_schema($faq);$snapshot['faq']=$faq;
  }
  $body.='<section class="rp-bottom-cta"><h2>'.profile_text('Temukan sajian untuk momen Anda','Find treats for your occasion').'</h2>'.profile_link('/menu/','Lihat menu & pesan →','Explore menu & order →','rp-button').'</section></main>';
  $schemas[]=['@context'=>'https://schema.org','@type'=>$path==='/tentang-kami/'?'AboutPage':($path==='/hubungi-kami/'?'ContactPage':'WebPage'),'url'=>CATALOG_ORIGIN.$path,'name'=>$title,'inLanguage'=>'id'];
  $schemas[]=['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Beranda','item'=>CATALOG_ORIGIN.'/'],['@type'=>'ListItem','position'=>2,'name'=>$title,'item'=>CATALOG_ORIGIN.$path]]];
  $descriptions=[
    '/tentang-kami/'=>'Kenali Ruethies Patisserie di Lippo Cikarang. Jelajahi kue klasik, camilan gurih, snack box dan galeri produk kami.',
    '/hubungi-kami/'=>'Alamat, jam buka, WhatsApp dan email Ruethies Patisserie di Lippo Cikarang. Dapatkan rute ke Ruko The Neo Patio East No. 51.',
    '/cara-pesan/'=>'Panduan memesan kue dan snack box Ruethies melalui WhatsApp. Sampaikan pilihan, jumlah serta tanggal dan konfirmasikan kebutuhan bersama tim kami.',
  ];
  return profile_shell($template,$body,$path,$title.' | Ruethies Patisserie',$descriptions[$path],$image,$schemas,$snapshot);
}
function profile_gallery_read(string $path): array {
  $items=catalog_read_json($path);
  foreach($items as $a){
    if(!is_array($a))throw new RuntimeException('Galeri tidak valid.');
    foreach(['img','imgFull']as$key)if(isset($a[$key])&&(!is_string($a[$key])||!preg_match('~\Aimages/[a-zA-Z0-9/_-]+\.(?:jpg|jpeg|png|webp)\z~D',$a[$key])))throw new RuntimeException('Foto galeri tidak valid.');
    if(!isset($a['img'])||!is_string($a['id']['cap']??null)||isset($a['en']['cap'])&&!is_string($a['en']['cap']))throw new RuntimeException('Caption galeri tidak valid.');
  }return $items;
}
