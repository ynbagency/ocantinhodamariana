{{-- Restaurant data for search engines. Only confirmed facts: anything missing is left out. --}}
@php
 $f=$restaurantFacts??[];
 $data=array_filter([
  '@'.'context'=>'https://schema.org','@'.'type'=>'Restaurant','name'=>$f['name']??'O Cantinho da Mariana',
  'url'=>url('/'),'image'=>url('/assets/partilha.jpg'),'logo'=>url('/assets/icons/icon-512.png'),'menu'=>url('/menu'),
  'servesCuisine'=>'Grelhados','telephone'=>!empty($f['phone'])?'+351 '.preg_replace('/^\+351\s*/','',$f['phone']):null,'hasMap'=>$f['maps_url']??null,
  'address'=>!empty($f['address'])?array_filter(['@'.'type'=>'PostalAddress','streetAddress'=>$f['address'],'postalCode'=>$f['postal_code']??null,'addressLocality'=>$f['locality']??'Condeixa-a-Nova','addressCountry'=>'PT']):null,
  'openingHoursSpecification'=>!empty($openHours)?['@'.'type'=>'OpeningHoursSpecification','dayOfWeek'=>['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'],'opens'=>sprintf('%02d:00',$openHours[0]),'closes'=>sprintf('%02d:00',$openHours[1])]:null,
 ]);
@endphp
<script type="application/ld+json">{!! json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP) !!}</script>
