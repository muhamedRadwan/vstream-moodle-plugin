<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Arabic language strings for mod_vstream.
 *
 * @package    mod_vstream
 * @copyright  2026 VStream
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'فيديو VStream';
$string['modulename'] = 'فيديو VStream';
$string['modulenameplural'] = 'فيديوهات VStream';
$string['modulename_help'] = 'تضمين فيديوهات VStream المحمية مع علامة مائية تلقائية ببيانات طالب Moodle، استكمال المشاهدة من آخر ثانية، وإتمام النشاط تلقائياً حسب نسبة المشاهدة.';
$string['pluginadministration'] = 'إدارة فيديو VStream';

$string['vstream:addinstance'] = 'إضافة نشاط فيديو VStream جديد';
$string['vstream:view'] = 'مشاهدة نشاط فيديو VStream';
$string['vstream:manage'] = 'إدارة إعدادات ربط VStream';

$string['name'] = 'عنوان الدرس';
$string['videosource_heading'] = 'مصدر فيديو VStream';
$string['libraryuuid'] = 'مكتبة VStream';
$string['libraryuuid_help'] = 'اختر مكتبة VStream التي تحتوي على الفيديو، أو اتركه تلقائياً ليتم استخراجه من رابط المشغل أو المكتبة الافتراضية.';
$string['library_select_auto'] = 'تلقائي (المكتبة الافتراضية أو من الرابط)';
$string['videouuid'] = 'رابط مشغل VStream أو معرّف الفيديو (UUID)';
$string['videouuid_help'] = 'الصق رابط مشغل VStream (مثل https://app.v-stream.net/player/{uuid}) أو اكتب معرّف الفيديو مباشرة، أو اختره من مكتبتك المتصلة بالأعلى.';
$string['picker_label'] = 'تصفح مكتبة VStream';
$string['picker_search_placeholder'] = 'ابحث في الفيديوهات بالعنوان...';
$string['picker_browse_btn'] = 'تحميل الفيديوهات';
$string['picker_select_btn'] = 'اختيار';
$string['picker_loading'] = 'جاري تحميل فيديوهات VStream...';
$string['picker_empty'] = 'لا توجد فيديوهات مطابقة لبحثك في هذه المكتبة.';
$string['picker_error'] = 'تعذّر تحميل الفيديوهات من VStream. يرجى مراجعة إعدادات الربط.';

$string['playbackoptions_heading'] = 'خيارات التشغيل والعرض';
$string['aspectratio'] = 'نسبة الأبعاد';
$string['aspectratio_auto'] = 'تلقائي (أفقي وعمودي)';
$string['autoplay'] = 'تشغيل تلقائي عند فتح الدرس';
$string['muted'] = 'بدء التشغيل بصوت مكتوم';
$string['loopvideo'] = 'تكرار الفيديو تلقائياً';

$string['completionpercent'] = 'نسبة المشاهدة المطلوبة للإتمام';
$string['completionpercent_label'] = 'يجب على الطالب مشاهدة ما لا يقل عن';
$string['completiondetail:percent'] = 'مشاهدة ما لا يقل عن {$a}% من الفيديو';
$string['progress_label'] = 'تقدّم المشاهدة';
$string['progress_completed'] = 'مكتمل';
$string['resetprogress'] = 'حذف سجل تقدم مشاهدة جميع الطلاب في VStream';
$string['nonewmodules'] = 'لا توجد فيديوهات VStream في هذا المقرر حتى الآن.';

$string['quickconnect_heading'] = 'الربط السريع مع VStream';
$string['quickconnect_intro'] = 'اربط موقع Moodle بحسابك في VStream بضغطة واحدة لمزامنة المكتبات، وتفعيل الروابط الموقّعة محلياً، وإضافة دومين موقعك لقائمة الدومينات المسموحة تلقائياً.';
$string['quickconnect_btn'] = 'ربط مع VStream';
$string['quickconnect_manage_btn'] = 'إدارة الربط مع VStream';
$string['quickconnect_reconnect_btn'] = 'إعادة الربط / تحديث المكتبات';
$string['status_connected'] = 'متصل ({$a} مكتبة متزامنة)';
$string['status_disconnected'] = 'غير متصل بعد';
$string['sync_libraries_btn'] = 'مزامنة المكتبات الآن';
$string['disconnect_btn'] = 'فصل الربط';
$string['back_to_settings'] = 'العودة إلى إعدادات VStream';
$string['redeem_code_heading'] = 'أو أدخل كود الربط السريع يدوياً';
$string['connect_code_label'] = 'كود الربط السريع (vsmd_*)';
$string['redeem_code_btn'] = 'ربط باستخدام الكود';
$string['connected_libraries_heading'] = 'مكتبات VStream المتصلة';
$string['library_name'] = 'اسم المكتبة';

$string['connect_success'] = 'تم ربط موقع Moodle بحساب VStream بنجاح مع حفظ مفاتيح التوقيع مشفّرة.';
$string['connect_error_state'] = 'فشل التحقق الأمني من الجلسة. يرجى الضغط على "ربط مع VStream" مرة أخرى.';
$string['connect_error_exchange'] = 'تعذّر إتمام الربط السريع مع VStream: {$a}';
$string['sync_success'] = 'تمت مزامنة {$a} مكتبة من VStream بنجاح.';
$string['sync_error'] = 'فشلت مزامنة مكتبات VStream: {$a}';
$string['disconnect_success'] = 'تم فصل موقع Moodle عن VStream وحذف بيانات الاعتماد المحفوظة.';

$string['setting_api_base_url'] = 'رابط واجهة VStream API الأساسي';
$string['setting_api_base_url_desc'] = 'الرابط الأساسي لطلبات VStream API (الافتراضي: https://app.v-stream.net).';
$string['setting_player_base_url'] = 'رابط مشغل VStream الأساسي';
$string['setting_player_base_url_desc'] = 'الرابط الأساسي لإطار مشغل VStream (الافتراضي: https://app.v-stream.net).';
$string['setting_manual_api_key'] = 'مفتاح API يدوي (اختياري)';
$string['setting_manual_api_key_desc'] = 'خيار بديل في حال تفضيل الإعداد اليدوي بدلاً من الربط السريع. يُحفظ مشفّراً بتشفير AES-256-GCM.';
$string['setting_default_library_uuid'] = 'معرّف المكتبة الافتراضية (UUID)';
$string['setting_default_library_uuid_desc'] = 'المكتبة الافتراضية المستخدمة عند عدم تحديد مكتبة داخل إعدادات الدرس.';
$string['setting_signing_mode'] = 'وضع توقيع روابط التشغيل';
$string['setting_signing_mode_desc'] = 'التوقيع المحلي يُنشئ رموز HMAC-SHA256 داخل Moodle مباشرة بدون أي تأخير إضافي.';
$string['setting_signing_mode_local'] = 'توقيع محلي عبر PHP (موصى به، بدون تأخير)';
$string['setting_signing_mode_api'] = 'توقيع عبر VStream API';
$string['setting_token_ttl'] = 'مدة صلاحية رابط التشغيل (بالثواني)';
$string['setting_token_ttl_desc'] = 'مدة صلاحية كل رابط تشغيل موقّع (من 60 إلى 86400 ثانية).';
$string['setting_lock_domain'] = 'قفل التشغيل على دومين Moodle فقط';
$string['setting_lock_domain_desc'] = 'ربط الرموز الموقّعة بدومين موقع Moodle لمنع تشغيل الروابط المسربة على مواقع أخرى.';
$string['setting_watermark_enabled'] = 'تفعيل العلامة المائية الديناميكية للطالب';
$string['setting_watermark_enabled_desc'] = 'إدراج بيانات طالب Moodle تلقائياً داخل رابط التشغيل الموقّع.';
$string['setting_watermark_template'] = 'قالب العلامة المائية للطالب';
$string['setting_watermark_template_desc'] = 'المتغيرات المتاحة: {name}, {first_name}, {last_name}, {email}, {username}, {id}, {idnumber}, {ip}, {site}, {course}.';
$string['setting_watermark_guest_label'] = 'نص العلامة المائية للزائر';
$string['setting_watermark_guest_label_desc'] = 'النص الافتراضي المعروض للمشاهدين غير المسجلين.';
$string['setting_resume_playback'] = 'استكمال التشغيل من آخر موضع';
$string['setting_resume_playback_desc'] = 'حفظ موضع المشاهدة للطالب واستئناف الفيديو تلقائياً من حيث توقف.';
$string['setting_default_completion_percent'] = 'نسبة الإتمام الافتراضية';
$string['setting_default_completion_percent_desc'] = 'نسبة المشاهدة الافتراضية عند تفعيل إتمام النشاط التلقائي (0–100).';

$string['missingidandcmid'] = 'معرّف النشاط أو الوحدة غير موجود.';
$string['error_invalid_videouuid'] = 'يرجى إدخال معرّف فيديو VStream صحيح أو رابط مشغل VStream (مثل https://app.v-stream.net/player/{uuid}).';
$string['error_invalid_completionpercent'] = 'يجب أن تكون نسبة المشاهدة المطلوبة بين 0 و 100.';
$string['error_no_library'] = 'لم يتم ربط أي مكتبة VStream بعد. يرجى إتمام الربط من إدارة الموقع أولاً.';

$string['privacy:progress'] = 'تقدّم مشاهدة فيديوهات VStream';
$string['privacy:metadata:vstream_progress'] = 'يحفظ موضع المشاهدة وأعلى نسبة مشاهدة وحالة إتمام النشاط لكل طالب.';
$string['privacy:metadata:vstream_progress:vstreamid'] = 'معرّف نشاط VStream.';
$string['privacy:metadata:vstream_progress:userid'] = 'معرّف الطالب الذي يشاهد الفيديو.';
$string['privacy:metadata:vstream_progress:currenttime'] = 'آخر موضع تشغيل محفوظ بالثواني.';
$string['privacy:metadata:vstream_progress:duration'] = 'المدة الإجمالية للفيديو بالثواني.';
$string['privacy:metadata:vstream_progress:maxpercent'] = 'أعلى نسبة مشاهدة مسجلة للطالب.';
$string['privacy:metadata:vstream_progress:completed'] = 'ما إذا كان الطالب قد استوفى شرط نسبة المشاهدة للإتمام.';
$string['privacy:metadata:vstream_progress:timemodified'] = 'وقت آخر تحديث لتقدّم المشاهدة.';
$string['privacy:metadata:vstream_player'] = 'تحتوي روابط التشغيل الموقّعة المرسلة لمشغل VStream على معرّف المشاهد ونص العلامة المائية الاختياري لحماية المحتوى.';
$string['privacy:metadata:vstream_player:userid'] = 'معرّف مستخدم Moodle المُدرج داخل رمز التشغيل الموقّع.';
$string['privacy:metadata:vstream_player:watermark'] = 'نص العلامة المائية الديناميكية المعروض فوق مشغل الفيديو حسب إعدادات مدير الموقع.';
