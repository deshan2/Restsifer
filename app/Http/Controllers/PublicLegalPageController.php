<?php

namespace App\Http\Controllers;

use App\Models\LegalPage;
use Illuminate\Contracts\View\View;

class PublicLegalPageController extends Controller
{
    public function show(string $slug): View
    {
        $documents = [
            'terms' => [
                'title' => 'Terms of Service',
                'intro' => 'These Terms explain the conditions for accessing and using Rentsifer. By using the platform, you agree to these terms.',
                'sections' => [
                    ['heading' => '1. About Rentsifer', 'body' => 'Rentsifer is an online property rental platform that helps people discover rental listings and connect with property owners and authorised agents. Unless expressly stated otherwise, Rentsifer is a platform provider and is not a party to the rental agreement between a property owner and a prospective tenant.'],
                    ['heading' => '2. Eligibility and accounts', 'body' => 'You must provide accurate, current information when creating an account and keep your login credentials secure. You are responsible for activity carried out through your account. You must promptly notify Rentsifer if you believe your account has been accessed without permission.'],
                    ['heading' => '3. Use of the platform', 'body' => 'You may use Rentsifer only for lawful property-related purposes. You must not misuse the platform, interfere with its operation, attempt unauthorised access, submit misleading information, or use another person’s account without permission.'],
                    ['heading' => '4. Listings and user content', 'body' => 'Users are responsible for the accuracy, legality and completeness of listings, photographs, descriptions and other material they submit. A listing must relate to a property the user is legally entitled to advertise. Rentsifer may review, restrict, hide or remove content that breaches these terms or applicable rules.'],
                    ['heading' => '5. Enquiries and rental arrangements', 'body' => 'Enquiries, viewing requests and communications made through Rentsifer do not create a tenancy or guarantee that a property is available. Users should independently verify property details, ownership or authority to rent, payment instructions, contract terms and any applicable fees before making commitments or payments.'],
                    ['heading' => '6. Prohibited conduct', 'body' => 'Fraud, impersonation, harassment, discrimination, scams, unlawful discrimination, misleading advertising, unauthorised data collection and attempts to bypass platform security are prohibited. Further details are provided in our Prohibited Content policy.'],
                    ['heading' => '7. Platform availability', 'body' => 'We aim to keep Rentsifer available and reliable, but uninterrupted access cannot be guaranteed. We may update, suspend or discontinue features for maintenance, security, legal or operational reasons.'],
                    ['heading' => '8. Suspension and termination', 'body' => 'We may restrict or suspend accounts or content where reasonably necessary to protect users, investigate suspected misuse, enforce platform rules or comply with legal obligations. Users may stop using the platform at any time.'],
                    ['heading' => '9. Disclaimers and liability', 'body' => 'To the extent permitted by applicable law, Rentsifer does not guarantee the accuracy of user-submitted listings, property availability, the conduct of users or the outcome of a rental transaction. Please also read our Disclaimer. Nothing in these terms excludes rights or liabilities that cannot lawfully be excluded.'],
                    ['heading' => '10. Changes and contact', 'body' => 'We may revise these terms from time to time. Updated terms will be published on this page with an updated version or date where appropriate. If you have questions, contact us through the Contact page or hello@rentsifer.com.'],
                ],
            ],
            'privacy' => [
                'title' => 'Privacy Policy',
                'intro' => 'This policy explains how Rentsifer may collect, use, store and protect personal information when you use the platform.',
                'sections' => [
                    ['heading' => '1. Information we collect', 'body' => 'Depending on how you use Rentsifer, information may include your name, email address, phone number, account credentials, profile details, property listing information, enquiries, viewing requests, reports, support messages and information you choose to provide. We may also collect technical information such as IP address, browser type, device information, access logs and interaction data.'],
                    ['heading' => '2. How we use information', 'body' => 'We may use information to create and manage accounts, authenticate users, verify email addresses, display listings, deliver enquiries and viewing requests, respond to support requests, prevent fraud and abuse, maintain security, improve the platform and meet legal obligations.'],
                    ['heading' => '3. How information is shared', 'body' => 'Information may be shared with relevant property owners or authorised agents when you contact them about a listing, with service providers who help operate the platform, or with authorities where disclosure is required or permitted by law. We do not make a promise that information will never be shared; sharing depends on the feature you use and the circumstances described in this policy.'],
                    ['heading' => '4. Public listing information', 'body' => 'Information included in a published property listing may be visible to visitors. Do not include personal contact details, private documents or sensitive information in public listing descriptions or photographs unless you are authorised and have considered the consequences.'],
                    ['heading' => '5. Cookies and similar technologies', 'body' => 'Rentsifer may use essential cookies or similar technologies to support sessions, security, preferences and core functionality. Optional analytics or marketing technologies should only be used where appropriately disclosed and where required consent has been obtained. See our Cookie Notice.'],
                    ['heading' => '6. Security and retention', 'body' => 'We use reasonable technical and organisational measures designed to protect information. No online service can guarantee absolute security. Information is retained for as long as reasonably necessary for the purposes described in this policy, legitimate operational needs and applicable legal requirements.'],
                    ['heading' => '7. Your choices and requests', 'body' => 'You should keep your account information accurate and protect your credentials. Depending on applicable law, you may have rights to request access, correction, deletion or restriction of certain personal information. Requests can be sent through our Contact page. We may need to verify your identity before responding.'],
                    ['heading' => '8. Children', 'body' => 'Rentsifer is intended for people legally able to use property rental services. Do not create an account or submit personal information if you are not legally eligible to do so.'],
                    ['heading' => '9. Changes and contact', 'body' => 'We may update this policy when our services or legal obligations change. The latest version will be displayed on this page. For privacy questions or requests, contact hello@rentsifer.com.'],
                ],
            ],
            'cookies' => [
                'title' => 'Cookie Notice',
                'intro' => 'This notice describes how cookies and similar technologies may be used on Rentsifer.',
                'sections' => [
                    ['heading' => '1. What cookies are', 'body' => 'Cookies are small text files stored by your browser. Similar technologies may store or access information on your device to support website functionality and understand how a service is used.'],
                    ['heading' => '2. Essential cookies', 'body' => 'Essential cookies may be required for core functions such as secure sessions, authentication, request security and remembering necessary preferences. These technologies help the website operate and cannot always be disabled through the site itself.'],
                    ['heading' => '3. Analytics and optional cookies', 'body' => 'If Rentsifer introduces analytics, personalisation or advertising cookies, those technologies should be described here and used in accordance with applicable consent requirements. Optional cookies should not be treated as enabled merely because you visit this page.'],
                    ['heading' => '4. Managing cookies', 'body' => 'You can usually manage or delete cookies through your browser settings. Blocking essential cookies may affect login, forms or other website features. Browser controls vary by browser and device.'],
                    ['heading' => '5. Updates', 'body' => 'This notice may be updated when the technologies used by Rentsifer change. For questions, contact hello@rentsifer.com.'],
                ],
            ],
            'listing-rules' => [
                'title' => 'Listing Rules',
                'intro' => 'These rules help keep Rentsifer property listings useful, accurate and safer for everyone.',
                'sections' => [
                    ['heading' => '1. Authority to advertise', 'body' => 'Only list a property if you own it or have permission and legal authority to advertise it. Agents must accurately represent their role and authority.'],
                    ['heading' => '2. Accurate information', 'body' => 'Provide truthful information about the property, rent, deposit, payment frequency, location, availability, facilities, size, furnishing and applicable conditions. Update or remove a listing when it is no longer available.'],
                    ['heading' => '3. Photographs and media', 'body' => 'Upload genuine photographs that relate to the advertised property and that you have the right to use. Do not use misleading images, stolen photographs, watermarked third-party images without permission or images that expose private information.'],
                    ['heading' => '4. Pricing and fees', 'body' => 'Clearly state rent, deposit, rent period and any mandatory charges. Do not advertise an artificially low price to attract enquiries and reveal materially different charges later.'],
                    ['heading' => '5. Location and privacy', 'body' => 'Provide a sufficiently useful location description while avoiding unnecessary disclosure of occupants’ private information, access codes, identity documents or other sensitive details.'],
                    ['heading' => '6. Duplicate and misleading listings', 'body' => 'Do not create duplicate listings to manipulate search results, advertise unavailable properties as available, misrepresent ownership, or conceal material facts about a property.'],
                    ['heading' => '7. Communication', 'body' => 'Respond respectfully and honestly to enquiries. Do not pressure users into unsafe payment methods, request unnecessary sensitive information or discriminate unlawfully.'],
                    ['heading' => '8. Moderation', 'body' => 'Rentsifer may review, reject, restrict, unpublish or remove listings that breach these rules, platform terms or applicable law. Repeated or serious violations may result in account restrictions.'],
                ],
            ],
            'prohibited-content' => [
                'title' => 'Prohibited Content',
                'intro' => 'The following content and behaviour are not allowed on Rentsifer.',
                'sections' => [
                    ['heading' => '1. Fraud and scams', 'body' => 'Fake properties, false ownership claims, impersonation, fraudulent payment requests, phishing, forged documents and deceptive offers are prohibited.'],
                    ['heading' => '2. False or misleading listings', 'body' => 'Do not publish fabricated availability, inaccurate prices, materially misleading descriptions, manipulated photographs or claims that cannot reasonably be substantiated.'],
                    ['heading' => '3. Discrimination and harassment', 'body' => 'Content that unlawfully discriminates, threatens, intimidates, harasses, humiliates or promotes hatred against individuals or groups is prohibited.'],
                    ['heading' => '4. Illegal or dangerous activity', 'body' => 'Do not use listings or messages to promote unlawful activity, trafficking, exploitation, violence, weapons, controlled substances or other dangerous conduct.'],
                    ['heading' => '5. Privacy violations', 'body' => 'Do not publish another person’s private contact details, identity documents, financial information, access credentials, private photographs or other personal information without a lawful basis and appropriate permission.'],
                    ['heading' => '6. Intellectual property violations', 'body' => 'Do not upload content, photographs, logos or documents that infringe another person’s copyright, trademark or other rights.'],
                    ['heading' => '7. Spam and platform abuse', 'body' => 'Spam, automated scraping, malicious links, malware, unauthorised advertising, attempts to manipulate rankings and interference with platform security are prohibited.'],
                    ['heading' => '8. Reporting and enforcement', 'body' => 'Use the report function or Contact page to notify us about suspected violations. Rentsifer may investigate and take proportionate action, including removing content or restricting accounts. Reports should be made honestly and not used to harass others.'],
                ],
            ],
            'disclaimer' => [
                'title' => 'Disclaimer',
                'intro' => 'Please read this disclaimer before relying on information or interacting with users through Rentsifer.',
                'sections' => [
                    ['heading' => '1. Platform role', 'body' => 'Rentsifer provides an online platform for discovering rental listings and facilitating communication. Unless expressly agreed otherwise in writing, Rentsifer is not the property owner, landlord, tenant, estate agent or party to a rental agreement between users.'],
                    ['heading' => '2. Listing accuracy', 'body' => 'Property information, photographs, availability, prices and descriptions may be supplied by users. Although we may apply moderation and safety measures, we do not independently guarantee every statement or listing.'],
                    ['heading' => '3. Independent verification', 'body' => 'Before paying money, signing documents or entering a property arrangement, independently verify the property, the identity and authority of the person advertising it, the rental terms, payment details and any relevant documents. Arrange a suitable viewing where possible.'],
                    ['heading' => '4. No professional advice', 'body' => 'Information on Rentsifer is general platform information and is not legal, financial, tax, valuation or other professional advice. Obtain independent advice where your circumstances require it.'],
                    ['heading' => '5. External services', 'body' => 'The platform may link to third-party websites or services. Rentsifer does not control and is not responsible for their content, availability, security or privacy practices.'],
                    ['heading' => '6. Limitation', 'body' => 'To the extent permitted by applicable law, Rentsifer disclaims implied warranties and is not responsible for losses arising from reliance on user-submitted information, user conduct, property conditions or transactions between users. Nothing in this notice limits liability or rights that cannot lawfully be limited or excluded.'],
                    ['heading' => '7. Contact', 'body' => 'If you identify suspicious content or have questions about this disclaimer, contact hello@rentsifer.com or use the Contact page.'],
                ],
            ],
        ];

        abort_unless(array_key_exists($slug, $documents), 404);

        $document = $documents[$slug];
        $published = LegalPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->first();

        if ($published) {
            $document['title'] = $published->title;
            $document['version'] = $published->version;
            $document['published_at'] = $published->published_at;
            $document['sections'] = [
                ['heading' => null, 'body' => $published->content],
            ];
            $document['is_custom'] = true;
        } else {
            $document['version'] = '1.0';
            $document['published_at'] = null;
            $document['is_custom'] = false;
        }

        return view('public.legal.show', compact('document', 'slug'));
    }
}