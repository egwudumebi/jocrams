<?php

declare(strict_types=1);

/**
 * Import or remove the 10 JOCRAMS Vol. 1, No. 1 articles uploaded for e-ISSN review,
 * and remove Print ISSN / "ISSN secured" references from the live ticker and breaking news post.
 *
 * Usage:
 *   php scripts/import-eissn-articles.php /path/to/pdfs-dir
 *   php scripts/import-eissn-articles.php --remove
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\PublishedArticleStatus;
use App\Models\JournalIssue;
use App\Models\NewsArticle;
use App\Models\PublishedArticle;
use App\Models\SystemSetting;
use App\Services\Journal\PublishedArticleService;
use App\Support\Settings\SiteBanner;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

$articles = [
    [
        'slug' => 'agenda-building-or-reverse-agenda-building-idp-camps-benue-state',
        'pdf_file' => '001 AGENDA BUILDING.pdf',
        'pdf_download_name' => 'jocrams-001-agenda-building-idp-camps-benue-state.pdf',
        'title' => 'Agenda-Building or Reverse Agenda-Building? A Content Analysis of Newspaper Coverage of Humanitarian Conditions in Internally Displaced Persons’ Camps in Benue State, Nigeria',
        'authors' => [
            [
                'name' => 'Ominyi Otugbeikwu',
                'affiliation' => 'Department of Mass Communication, Federal Polytechnic Wannune, Benue State, Nigeria',
                'orcid' => '0009-0009-3482-1003',
            ],
            [
                'name' => 'Onuwa Paul Ikwu',
                'affiliation' => 'Department of Journalism and Media Studies, Philomath University City Campus, Maitama, Abuja, Nigeria',
                'orcid' => '0009-0006-5748-6832',
            ],
        ],
        'abstract' => 'This study, titled “Agenda-building or Reverse Agenda-building? A Content Analysis of Newspaper Coverage of Humanitarian Conditions in IDP Camps in Benue State,” examined newspaper coverage of humanitarian conditions in Internally Displaced Persons’ (IDP) camps in Benue State, Nigeria, focusing on the representation of IDP voices and textual indications of conventional and reverse agenda-building. The study adopted a quantitative content analysis design to examine materials published in Daily Trust and Vanguard between January and December 2025. The newspapers were purposively selected, while total enumeration was used to include all relevant items identified. A total of 730 physical editions were screened, producing 21 relevant items. Supplementary searches of the newspapers’ online archives yielded 28 additional unique items, bringing the total to 49. Data were analysed using frequencies and percentages. Two Mass Communication teachers with requisite knowledge of content analysis assessed the coding instrument, while intercoder reliability testing on 20 items produced a Cohen’s Kappa coefficient of 0.80. Findings showed that 14 items contained direct contributions from IDPs, while 35 did not. Regarding agenda-building patterns, 37 items reflected conventional agenda-building, four indicated reverse agenda-building, while eight were classified as intermediate or indeterminate. Humanitarian Response and Recovery was the dominant frame. The study concludes that conventional agenda-building was more evident in the published materials than reverse agenda-building, although some bottom-up contributions were identified. It recommends greater attention to the direct experiences and concerns of displaced persons in newspaper reporting. The findings describe patterns in published content and do not establish actual newsroom decisions or causal influence.',
        'keywords' => 'Agenda-building, reverse agenda-building, newspaper coverage, internally displaced persons, humanitarian conditions',
        'sort_order' => 1,
    ],
    [
        'slug' => 'air-pollution-communication-preventive-health-behaviour-asaba',
        'pdf_file' => '005  AIR POLLUTION  by Ifreke John JOCRAMS.pdf',
        'pdf_download_name' => 'jocrams-005-air-pollution-communication-asaba.pdf',
        'title' => 'Air Pollution Communication and Preventive Health Behaviour among Residents of Asaba, Delta State, Nigeria',
        'authors' => [
            [
                'name' => 'Ifreke Malachi John',
                'affiliation' => 'Department of Development Communication, Southern Delta University, Ozoro, Delta State, Nigeria',
                'orcid' => '0009-0000-2830-5170',
            ],
            [
                'name' => 'Raymond Aghomi, PhD',
                'affiliation' => 'Department of Advertising, Southern Delta University, Ozoro, Delta State, Nigeria',
                'orcid' => '0009-0005-9588-2919',
            ],
            [
                'name' => 'Oju Aherede Oghenefegor',
                'affiliation' => 'Department of Public Relations, Southern Delta University, Ozoro, Delta State, Nigeria',
                'orcid' => '0009-0004-1015-9186',
            ],
            [
                'name' => 'Okpubeku Freedom Eturhoma',
                'affiliation' => 'Department of Journalism and Media Studies, Southern Delta University, Ozoro, Delta State, Nigeria',
                'orcid' => '0009-0001-8468-1207',
            ],
        ],
        'abstract' => "Air pollution continues to be one of the greatest environmental and public health problems worldwide. It is estimated that 99% of the world's population is exposed to air that is not in compliance with the recommended air quality limits. Exposure to ambient and household air pollution causes about 6.7 million premature deaths every year. The current study explores the communication and preventive health behaviour of the residents of Asaba about air pollution. In particular, the study explored the extent to which residents received messages about air pollution, their awareness and perceived risk of air pollution hazards, and the preventive health behaviours adopted by residents. This study used the survey method of research. The study population comprised approximately 500,000 residents of Asaba. A multi-stage sampling procedure was used to select 400 respondents, with the sample size determined using the Taro Yamane formula. A structured questionnaire was used for the data collection and frequency counts, percentages, mean scores and standard deviation were used for the data analysis. The results indicated that residents' exposure to environmental communication messages was high, as was their awareness of the hazards of air pollution. However, the uptake of preventive health behaviour was moderate. The study finds that environmental communication plays a significant role in raising public awareness but there is a need for better components of behavioural change to facilitate better preventive health responses. The study suggests the need for continuous environmental communication campaigns, environmental education based on the community, and the use of digital communication platforms.",
        'keywords' => 'Air pollution communication, environmental communication, preventive health behaviour, public health, risk perception, Asaba, Nigeria',
        'sort_order' => 2,
    ],
    [
        'slug' => 'artificial-intelligence-climate-change-communication-nigeria',
        'pdf_file' => '009 Artificial Intelligence and climate change.pdf',
        'pdf_download_name' => 'jocrams-009-ai-climate-change-communication-nigeria.pdf',
        'title' => 'Artificial Intelligence and Climate Change Communication in Nigeria: Opportunities and Challenges for Inclusive Environmental Awareness',
        'authors' => [
            [
                'name' => 'Chidiebere Adaolisa Ucha',
                'affiliation' => 'Department of Mass Communication, Ebonyi State University, Abakaliki, Nigeria',
                'orcid' => '0009-0007-8742-939X',
            ],
        ],
        'abstract' => 'The growing threat of climate change in Nigeria highlights the need for effective and inclusive communication strategies that enable diverse populations to understand environmental risks and participate in climate-related responses. However, language barriers, limited digital access, literacy differences and socioeconomic inequalities continue to constrain effective climate communication. This study examined the opportunities and challenges of using artificial intelligence (AI) for inclusive climate change communication in Nigeria. Specifically, it explored emerging AI applications, assessed their potential to improve information accessibility, reach and understanding; identified challenges associated with misinformation, algorithmic bias and digital inequality, and examined their implications for participatory and culturally relevant environmental awareness. The study adopted a qualitative documentary research design, drawing on scholarly publications, empirical studies, policy documents and institutional reports published primarily between 2020 and 2026. The materials were analyzed thematically within the framework of Diffusion of Innovations Theory. Findings indicate that AI offers potential applications in content production, summarization, translation, speech technologies and interactive information services. These applications could complement conventional media and community-based communication by making climate information more accessible and adaptable to diverse audiences. However, misinformation, linguistic limitations, algorithmic bias, inadequate digital infrastructure, privacy concerns and limited institutional capacity remain significant challenges. The study concludes that AI can support inclusive climate change communication when combined with human oversight, indigenous-language validation, digital inclusion and meaningful community participation. It recommends a human-centered approach to AI adoption that prioritizes accuracy, accessibility, accountability and local relevance.',
        'keywords' => 'Artificial intelligence, climate change communication, environmental awareness, digital inclusion, Nigeria',
        'sort_order' => 3,
    ],
    [
        'slug' => 'artificial-intelligence-tools-misleading-content-social-media-ethiope-east',
        'pdf_file' => '010 ARTIFICIAL INTELLIGENCE.pdf',
        'pdf_download_name' => 'jocrams-010-ai-tools-misleading-content-social-media.pdf',
        'title' => 'Artificial Intelligence Tools and Misleading Content on Social Media: A Survey of Users’ Awareness, Exposure, and Detection in Ethiope East, Delta State, Nigeria',
        'authors' => [
            [
                'name' => 'JOCRAMS Contributor',
                'affiliation' => 'Department of Mass Communication, Delta State, Nigeria',
                'orcid' => null,
            ],
        ],
        'abstract' => 'This study looked at how much social media users in Ethiope East, Delta State, Nigeria know about AI-generated misleading content, how often they come across it, and how well they can spot it. It covered users’ understanding of synthetic content, the exposure they reported, how well they think they can tell real information from fake, what they know about detection tools and how well they think those tools work, and their digital literacy. The study used a cross-sectional survey with a structured questionnaire. Out of 400 questionnaires given out, 352 were properly filled in and analysed using frequencies, percentages and mean scores. Three theories guided the work: the Elaboration Likelihood Model, Social Cognitive Theory and the Social Amplification of Risk Framework. The grand mean was 2.78. Digital literacy scored highest (3.05), followed by awareness and understanding (2.87), exposure (2.79), and awareness and perceived effectiveness of detection tools (2.67). Perceived ability to tell real information from AI-generated misleading content scored lowest (2.53). Respondents reported good habits for checking information, but they were less sure about spotting technical signs of manipulation, and they knew little about detection tools. The study concludes that awareness has to come with practical skills for checking and detecting fake content. It recommends continued public awareness campaigns, hands-on training in spotting AI-generated content, wider teaching about detection tools, and building digital literacy into community education programmes.',
        'keywords' => 'Artificial intelligence, misleading content, social media, user awareness, content exposure, detection tools, digital literacy',
        'sort_order' => 4,
    ],
    [
        'slug' => 'reputation-management-strategies-political-parties-2023-delta-state',
        'pdf_file' => '011 ASSESSMENT OF THE REPUTATION 011.pdf',
        'pdf_download_name' => 'jocrams-011-reputation-management-political-parties-delta-state.pdf',
        'title' => 'Assessment of the Reputation Management Strategies of Select Political Parties during the 2023 Governorship Elections in Delta State',
        'authors' => [
            [
                'name' => 'Florence Oghenekome Chukwuebuni',
                'affiliation' => 'Department of Film and Multimedia, Southern Delta University, Ozoro, Delta State, Nigeria',
                'orcid' => '0009-0003-6682-4280',
            ],
            [
                'name' => 'Daniel Ofomegbe Ekhareafo, PhD',
                'affiliation' => 'Department of Mass Communication, University of Benin, Nigeria',
                'orcid' => '0009-0000-8317-2569',
            ],
            [
                'name' => 'Ezekiel Segun Asemah, PhD',
                'affiliation' => 'Department of Mass Communication, Glorious Vision University, Ogwa, Nigeria',
                'orcid' => null,
            ],
        ],
        'abstract' => "This study examined the reputation management strategies adopted by key political parties during the 2023 Delta State governorship election. Set against a dynamic, digital media landscape, the research aimed to assess the extent and effectiveness of these strategies in shaping voter perception and influencing electoral outcomes. Guided by Image Restoration Theory and Impression Management Theory, the study explored how candidates managed their public image and mitigated adverse publicity. The research employed a mixed-methods approach, integrating quantitative surveys and qualitative interviews, with a sample size of 400 selected across three local government areas in Delta State. Data were analysed using descriptive statistics for quantitative responses, while thematic coding was applied to qualitative interviews, allowing comprehensive insights into participants' awareness and attitudes toward reputation management. Findings indicated high familiarity with reputation management (54.4%) and substantial engagement by political figures (63.3%), particularly through grassroots mobilisation, social media, and crisis communication. Strategies were shown to have significantly influenced voter behaviour, as 54.4% of respondents acknowledged a substantial impact on their voting decisions. However, 63.3% of participants expressed concerns over ethical implications, calling for regulatory oversight. The study concluded that reputation management was instrumental in shaping voter perceptions but highlighted the need for transparent, ethical practices. Key recommendations included implementing regulatory frameworks to guide fair use of reputation management in political campaigns.",
        'keywords' => 'Reputation management, Delta State, Image Restoration Theory, Impression Management Theory, voting behaviour',
        'sort_order' => 5,
    ],
    [
        'slug' => 'communicating-moral-values-didactic-storytelling-biase-fables',
        'pdf_file' => '018 COMMUNICATING MORAL VALUES.pdf',
        'pdf_download_name' => 'jocrams-018-communicating-moral-values-biase-fables.pdf',
        'title' => 'Communicating Moral Values through Didactic Storytelling: A Study of Five Fables among the Biase People of Cross River State, Nigeria',
        'authors' => [
            [
                'name' => 'Leonard Odum Ojorgu, PhD',
                'affiliation' => 'Department of Development Communication, University of Calabar, Calabar, Nigeria',
                'orcid' => null,
            ],
            [
                'name' => 'Oshaka Godspower Odey',
                'affiliation' => 'Department of Public Relations, University of Calabar, Calabar, Nigeria',
                'orcid' => null,
            ],
        ],
        'abstract' => 'This study examined how didactic storytelling communicates moral values through five selected fables told among the people of Biase, Cross River State, Nigeria. It was guided by four objectives: to identify the moral values communicated through the five selected fables; examine how characters, conflicts and narrative outcomes communicate these values; explain the relevance of the stories to social relationships and communal life; and investigate how didactic storytelling contributes to moral education and cultural continuity. The study was anchored on Fisher’s Narrative Paradigm and Kohlberg’s Moral Development Theory. It adopted a qualitative interview study design. The population comprised individuals knowledgeably involved in traditional fable storytelling in Biase. Six participants were purposively selected. Data were collected through semi-structured interviews, using audio-recording devices and writing materials. Data were analysed thematically. Findings revealed that didactic storytelling serves as a traditional means of preserving moral order and shaping ethical consciousness. The five fables communicated values including hospitality, honesty, fairness, responsibility, discernment, humility, gratitude, discipline and selflessness through characters’ actions, conflicts and consequences. Participants agreed that cleverness without honesty destroys trust, that one careless act can destroy communal resources. Participants disagreed on whether disobedience should be punished severely or corrected through guidance. The study concludes that didactic storytelling remains a valuable resource for moral education and cultural continuity in Biase. It recommends documenting and digitally preserving indigenous fables, incorporating relevant narratives into school curricula, and engaging community elders, parents and cultural organisations in intergenerational storytelling.',
        'keywords' => 'Didactic storytelling, moral values, fables, moral education, cultural transmission',
        'sort_order' => 6,
    ],
    [
        'slug' => 'students-perception-apple-iphone-quality-brand-loyalty-uat',
        'pdf_file' => '019 Students Perception of Apple iPhone.pdf',
        'pdf_download_name' => 'jocrams-019-students-perception-apple-iphone-brand-loyalty.pdf',
        'title' => 'Students’ Perception of Apple iPhone Quality and Brand Loyalty: A Study of the University of Africa, Toru-Orua, Bayelsa State',
        'authors' => [
            [
                'name' => 'Awipi Pius Lambert',
                'affiliation' => 'Department of Mass Communication, University of Africa, Toru-Orua, Sagbama, Bayelsa State, Nigeria',
                'orcid' => '0009-0002-4781-1196',
            ],
        ],
        'abstract' => 'This study examined students’ perception of Apple iPhone quality and its relationship with brand loyalty at the University of Africa, Toru-Orua, Bayelsa State. Its objectives were to identify the level of iPhone ownership and the duration of use, assess students’ perception of iPhone quality, measure their loyalty to the brand, and examine the relationship between perceived quality and brand loyalty. The study was guided by Keller’s (1993) Brand Equity Theory and Zeithaml’s (1988) Perceived Quality Framework. A survey research design was adopted, with a questionnaire as the only instrument, administered online through WhatsApp. A total of 215 valid responses were analysed using descriptive statistics and Pearson correlation. The results show that 66.5% of the respondents currently own an iPhone and a further 19.1% previously owned one. Among respondents with direct experience of the phone (n = 184), the mean perceived quality score was 4.20 on a five-point scale, with after-sales service and warranty support rated lowest (M = 3.61), and the mean brand loyalty score was 4.04. Perceived quality was strongly and positively associated with brand loyalty (r = .714, p < .01). The study concludes that, among the respondents, positive perceptions of iPhone quality are associated with brand loyalty. It recommends that Apple sustain the design, performance and software reliability that students rate highly, improve after-sales service and warranty support for student users, and expand student-friendly purchasing options.',
        'keywords' => 'Brand quality, brand loyalty, students’ perception, Apple iPhone, brand equity',
        'sort_order' => 7,
    ],
    [
        'slug' => 'deepfakes-ai-generated-misinformation-electoral-integrity-cross-river',
        'pdf_file' => '020 Edited DEEPFAKE AI GENERATED 020 REVIEWERS COMMENT.pdf',
        'pdf_download_name' => 'jocrams-020-deepfakes-ai-misinformation-electoral-integrity.pdf',
        'title' => 'Deepfakes, AI-Generated Misinformation, and Electoral Integrity in the Pre-2027 Presidential Election in Cross River State, Nigeria',
        'authors' => [
            [
                'name' => 'Anthony Nku Obi, PhD',
                'affiliation' => 'Department of Public Relations and Mass Communication, University of Calabar, Nigeria',
                'orcid' => '0009-0009-5829-0139',
            ],
            [
                'name' => 'Anthony Bassey Igiri, PhD',
                'affiliation' => 'Department of Development Communication, University of Calabar, Nigeria',
                'orcid' => '0009-0004-0857-2318',
            ],
            [
                'name' => 'Stephen Regie Nyong, PhD',
                'affiliation' => 'Department of Public Relations, University of Calabar, Nigeria',
                'orcid' => '0000-0002-9087-6772',
            ],
            [
                'name' => 'Kalita Joseph Aruku, PhD',
                'affiliation' => 'Department of Strategy Communication, University of Calabar, Nigeria',
                'orcid' => '0009-0008-8062-1697',
            ],
        ],
        'abstract' => 'Deepfakes and AI-generated political misinformation present emerging challenges to electoral integrity, particularly in developing democracies. This study examined exposure to AI-generated political misinformation and its association with perceived electoral integrity in Cross River State, Nigeria, ahead of the 2027 presidential election. A convergent mixed-methods design involving 600 survey respondents across six local government areas and 24 stakeholder interviews was employed. Data were analysed using descriptive statistics, reliability analysis, hierarchical multivariable regression and thematic analysis. The findings showed diverse patterns of digital information exposure and varying measurement reliability across questionnaire constructs. The Perceived Electoral Integrity Index recorded a mean of 3.103. Model 1 explained 2.8% of the variance in perceived electoral integrity, while Models 2 and 3 explained 5.1% and 33.5% in total, respectively. Blocks C, D and E demonstrated statistically significant adjusted associations, although measurement limitations warranted cautious interpretation, particularly for Block D. Qualitative findings identified verification challenges, delayed institutional communication, campaign accountability, public education, technical detection and interpersonal information sharing. The study concludes that perceived electoral integrity is associated with broader informational and institutional factors rather than misinformation exposure alone. It recommends coordinated verification mechanisms, timely electoral communication, responsible political campaigning and context-sensitive media literacy initiatives to strengthen electoral resilience ahead of the 2027 presidential election.',
        'keywords' => 'Deepfakes, artificial intelligence, political misinformation, electoral integrity, Cross River State',
        'sort_order' => 8,
    ],
    [
        'slug' => 'digital-multimedia-political-discourse-national-integration-nigeria',
        'pdf_file' => '022 digital multimedia.pdf',
        'pdf_download_name' => 'jocrams-022-digital-multimedia-political-discourse-nigeria.pdf',
        'title' => 'Digital Multimedia, Political Discourse and National Integration in Nigeria: Interregional Political Communication and Youth Engagement',
        'authors' => [
            [
                'name' => 'Wodu Adindu Obinuchi, PhD',
                'affiliation' => 'Department of Mass Communication, Ignatius Ajuru University of Education, Rivers State, Nigeria',
                'orcid' => '0009-0004-6446-7555',
            ],
            [
                'name' => 'Nyeche Ngozi Chidinma',
                'affiliation' => 'Department of Mass Communication, Ignatius Ajuru University of Education, Rivers State, Nigeria',
                'orcid' => null,
            ],
        ],
        'abstract' => 'Digital multimedia has expanded opportunities for political information, public expression and civic engagement among young Nigerians. Its capacity to connect people across geopolitical boundaries, however, does not necessarily translate into national integration. This paper examines the integrative and divisive implications of digital multimedia for political discourse and interregional communication among Nigerian youths. It adopts a targeted integrative review and conceptual synthesis of scholarly publications on digital political participation, electoral communication, youth mobilisation, misinformation, hate speech and national cohesion, with emphasis on Nigerian studies. The review is guided by Participatory Communication Theory and Framing Theory. The literature indicates that digital platforms can support political awareness, networked mobilisation, dialogue, collaborative advocacy and the circulation of experiences beyond local communities. Evidence from studies of the 2019 elections and the #EndSARS protests also demonstrates that online engagement can support civic action and documentation. At the same time, digital political spaces may reproduce ethnic and regional stereotypes, partisan hostility, misinformation, unequal participation and polarised interpretations of public events. The paper argues that the integrative value of digital multimedia depends less on access alone than on the quality of participation, inclusive interaction, media literacy, framing practices and the broader political environment. It recommends interregional youth dialogue initiatives, fact-checking and media-literacy education, responsible political communication, equitable digital access and further empirical research across Nigeria’s six geopolitical zones. This review is targeted rather than systematic; its search and selection process is reported transparently, but it does not claim exhaustive coverage or a PRISMA-based screening count.',
        'keywords' => 'Digital multimedia, political discourse, national integration, interregional communication, political engagement',
        'sort_order' => 9,
    ],
    [
        'slug' => 'influencer-marketing-brand-loyalty-university-students-nigeria',
        'pdf_file' => '027 Revised-Influencer_Marketing_Brand_Loyalty.pdf',
        'pdf_download_name' => 'jocrams-027-influencer-marketing-brand-loyalty-nigeria.pdf',
        'title' => 'Influencer Marketing and Brand Loyalty among University Students in Nigeria: The Mediating Role of Perceived Credibility – A Cross-Institutional Quantitative Study',
        'authors' => [
            [
                'name' => 'JOCRAMS Contributor',
                'affiliation' => 'Southern Delta University, Ozoro & Novena University, Ogume, Delta State, Nigeria',
                'orcid' => null,
            ],
        ],
        'abstract' => 'Although the digital tool of influencer marketing is relevant for attracting young people, little empirical research on this is available in Africa. This is a quantitative cross-sectional study that explored the relationships between influencer marketing and brand loyalty with the mediation of perceived credibility among 384 undergraduate students of Southern Delta University (SDU) (public university) and Novena University (NU) (private university) in Delta State, Nigeria. Data was obtained by using the structured questionnaire and then analysed using Partial Least Squares Structural Equation Modelling (PLS-SEM) based on the theories of Source Credibility Theory and Parasocial Interaction Theory. Influencer marketing significantly influenced both perceived credibility (β = 0.582, t = 12.847, p < 0.001) and brand loyalty (β = 0.318, t = 6.210, p < 0.001). The relationship was partially mediated, with the indirect effect of perceived credibility being 0.303 (95% CI [0.254, 0.352]) which represented 48.8% of the total effect. This relationship of influencer marketing and credibility was more pronounced at NU than at SDU (β = 0.621 vs. 0.548). The results contribute to the existing knowledge on credibility mechanisms in the context of digital persuasion in higher education in Africa, and can be relevant to marketers, influencers, and university stakeholders in Nigeria.',
        'keywords' => 'Influencer marketing, brand loyalty, perceived credibility, parasocial interaction, university students, Nigeria',
        'sort_order' => 10,
    ],
];

$arg = $argv[1] ?? null;

if ($arg === '--remove') {
    $slugs = array_column($articles, 'slug');
    $found = PublishedArticle::query()->whereIn('slug', $slugs)->get();
    $service = app(PublishedArticleService::class);

    foreach ($found as $article) {
        $service->delete($article);
        echo "Deleted: {$article->slug}\n";
    }

    echo 'Removed '.count($found)." e-ISSN articles.\n";
    exit(0);
}

// 1. Update breaking news ticker & announcement to remove "ISSN secured" / Print ISSN wording.
$newTicker = 'SICAMA secures Crossref DOI prefix 10.68641 for JOCRAMS · Crossref membership approved · Next goal: Google Scholar indexing · Members & scholars: submit your manuscripts now';

SystemSetting::query()->updateOrCreate(
    ['group_name' => 'general', 'setting_key' => 'site_banner_message'],
    ['setting_value' => $newTicker, 'is_secret' => false],
);

$news = NewsArticle::query()->where('slug', 'sicama-secures-crossref-doi-prefix')->first();
if ($news) {
    $body = (string) $news->body;
    $body = str_replace("<li>ISSN secured</li>\n", '', $body);
    $body = str_replace('<li>ISSN secured</li>', '', $body);
    $body = str_replace('With our active website, ISSN, Crossref membership,', 'With our active website, Crossref membership,', $body);
    $news->body = $body;
    $news->save();
    echo "Updated news article #{$news->id} ({$news->slug})\n";
}

SiteBanner::clearCache();
echo "Updated site_banner_message and cleared SiteBanner cache.\n";

// 2. Import the 10 articles into Vol. 1, No. 1.
$pdfDir = $arg ? rtrim($arg, '/') : null;
if (! $pdfDir || ! is_dir($pdfDir)) {
    fwrite(STDERR, "Usage: php scripts/import-eissn-articles.php /path/to/pdfs-dir\n");
    exit(1);
}

$issue = JournalIssue::query()->orderBy('id')->first();
$service = app(PublishedArticleService::class);
$publishedAt = now()->toDateString();

foreach ($articles as $item) {
    $sourcePdf = $pdfDir.'/'.$item['pdf_file'];
    if (! is_file($sourcePdf)) {
        fwrite(STDERR, "Missing PDF: {$sourcePdf}\n");
        exit(1);
    }

    $existing = PublishedArticle::query()->where('slug', $item['slug'])->first();

    $payload = [
        'slug' => $item['slug'],
        'title' => $item['title'],
        'authors' => $item['authors'],
        'abstract' => $item['abstract'],
        'keywords' => $item['keywords'],
        'article_type' => 'Research Article',
        'published_at' => $existing?->published_at?->toDateString() ?? $publishedAt,
        'journal_issue_id' => $issue?->id,
        'volume_number' => 1,
        'issue_number' => 1,
        'copyright' => '© 2026 The Author(s). Published by SICAMA Initiative.',
        'license' => 'CC BY 4.0',
        'status' => PublishedArticleStatus::Published->value,
        'is_crossref_sample' => false,
        'sort_order' => $item['sort_order'],
        'regenerate_citation' => true,
    ];

    if ($existing) {
        $article = $service->update($existing, $payload);
        $action = 'Updated';
    } else {
        $article = $service->create($payload);
        $action = 'Created';
    }

    // Store/replace PDF on the 'local' disk (storage/app/private)
    $oldPath = $article->pdf_path;
    $targetPath = 'published-articles/'.$article->uuid.'/'.Str::uuid().'.pdf';
    Storage::disk('local')->put($targetPath, file_get_contents($sourcePdf));
    $article->pdf_path = $targetPath;
    $article->pdf_original_filename = $item['pdf_download_name'];
    $article->save();

    if ($oldPath && $oldPath !== $targetPath) {
        Storage::disk('local')->delete($oldPath);
    }

    echo "{$action} #{$article->id}: {$article->slug} (PDF: {$targetPath})\n";
}

echo "Done! All 10 articles imported and published.\n";
