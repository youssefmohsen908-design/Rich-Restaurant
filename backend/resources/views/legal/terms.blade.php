@extends('layouts.app')
@section('title', __('messages.terms').' · Rich')
@section('content')
@php($ar = app()->getLocale() === 'ar')
<section class="page-heading"><span class="eyebrow">Rich</span><h1>{{ __('messages.terms') }}</h1></section>
<section class="section-wrap"><div class="form-card legal">
@if($ar)
  <h2>الطلبات</h2>
  <p>الطلب يُعتبر مؤكداً بعد قبول المطعم له. يحق للمطعم رفض أو إلغاء الطلب إذا كان الصنف غير متوفر أو تعذّر التوصيل.</p>
  <h2>الأسعار والدفع</h2>
  <p>الأسعار الأساسية بالدرهم الإماراتي وقت الطلب هي المعتمدة، وتظهر لك بعملة دولتك بسعر تقريبي. الدفع يتم بالدرهم الإماراتي. في الدفع بالتحويل أو المحفظة لا يُعتبر الدفع مكتملاً إلا بعد مراجعة الإيصال من فريق ريتش.</p>
  <h2>التوصيل</h2>
  <p>رسوم ومناطق التوصيل تظهر في صفحة إتمام الطلب إن كانت مفعّلة.</p>
  <h2>الإلغاء والشكاوى</h2>
  <p>للإلغاء أو الاسترداد أو أي مشكلة، أرسل شكوى من صفحة «الشكاوى» مع رقم الطلب.</p>
  <h2>الاستخدام</h2>
  <p>يُمنع إساءة استخدام الموقع أو محاولة اختراقه أو إدخال بيانات غير صحيحة. قد نوقف الحسابات المخالفة.</p>
@else
  <h2>Orders</h2>
  <p>An order is confirmed once the restaurant accepts it. The restaurant may reject or cancel an order if an item is unavailable or delivery is not possible.</p>
  <h2>Prices and payment</h2>
  <p>Base prices are in AED at the time of ordering. They are shown in your country’s currency at an approximate rate, and payment is always charged in AED. For transfer or wallet payments, payment is complete only after the Rich team reviews your receipt.</p>
  <h2>Delivery</h2>
  <p>Delivery fees and areas are shown at checkout when enabled.</p>
  <h2>Cancellations and complaints</h2>
  <p>For cancellations, refunds or any problem, send a complaint from the Complaints page with your order number.</p>
  <h2>Use of the site</h2>
  <p>Do not misuse or attack the site or submit false information. Violating accounts may be suspended.</p>
@endif
<p class="muted small">{{ $ar ? 'هذه الصفحة نموذج عام؛ يُنصح بمراجعتها قانونياً قبل الإطلاق.' : 'This is a general template; have it reviewed legally before launch.' }}</p>
</div></section>
@endsection
