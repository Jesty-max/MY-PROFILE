<?php

/**
 * Central profile configuration for Jestmore Nangabo Khapwondi.
 * Update contact links, email, or add new projects here without touching markup.
 */

return [
    'meta' => [
        'site_title' => 'Jestmore Nangabo Khapwondi — Full-Stack Developer',
        'description' => 'Full-stack developer based in Nairobi, Kenya, building practical web and desktop applications—from offline-first systems and POS logic to data-driven dashboards.',
        'language' => 'en',
    ],
    'identity' => [
        'name' => 'Jestmore Nangabo Khapwondi',
        'short_name' => 'Jestmore Khapwondi',
        'initials' => 'JK',
        'title' => 'Full-Stack Developer',
        'location' => 'Nairobi, Kenya',
        'availability' => 'Open to software engineering & systems projects',
        'portrait' => 'assets/images/jestmore-portrait.jpg',
        'portrait_alt' => 'Portrait of Jestmore Nangabo Khapwondi, Full-Stack Developer in a navy suit',
        'tagline' => 'Engineering resilient web, desktop, and offline-first systems built to perform in the real world.',
        'bio' => 'Full-stack developer based in Nairobi, Kenya, building practical, reliable web and desktop applications from UI to database. Experienced in turning real-world operational workflows—including offline-first systems, inventory and point-of-sale logic, and data-driven dashboards—into clean, maintainable software.',
    ],
    'capabilities' => [
        [
            'value' => 'Offline-First',
            'label' => 'Zero-Downtime Local Sync',
        ],
        [
            'value' => 'UI → DB',
            'label' => 'End-to-End Architecture',
        ],
        [
            'value' => 'Encrypted',
            'label' => 'SQLCipher & Audit-Ready',
        ],
        [
            'value' => 'Web + Native',
            'label' => 'React, PHP & Tauri Rust',
        ],
    ],
    'pillars' => [
        [
            'title' => 'Offline-First & Resilient Systems',
            'description' => 'Designing applications that operate reliably without constant connectivity using local encrypted storage, deterministic business rules, and cloud synchronization.',
        ],
        [
            'title' => 'Full-Stack & Desktop Execution',
            'description' => 'Moving seamlessly from responsive TypeScript and React interfaces to PHP, REST APIs, relational databases, and native Tauri + Rust desktop apps.',
        ],
        [
            'title' => 'Operational & M&E Grounding',
            'description' => 'Combining software engineering with project coordination and monitoring & evaluation experience to translate complex field workflows into structured software.',
        ],
    ],
    'skills' => [
        'frontend' => [
            'label' => 'Frontend',
            'summary' => 'Accessible, responsive interfaces and component architectures.',
            'items' => [
                'HTML5',
                'CSS3',
                'Tailwind CSS',
                'JavaScript',
                'TypeScript',
                'React',
                'Next.js',
            ],
        ],
        'backend' => [
            'label' => 'Backend, Databases & Desktop',
            'summary' => 'APIs, encrypted local persistence, cloud backends, and native desktop runtimes.',
            'items' => [
                'PHP',
                'SQLite / SQLCipher',
                'Supabase',
                'REST APIs',
                'Rust',
                'Tauri',
            ],
        ],
        'workflow' => [
            'label' => 'Tools & Workflow',
            'summary' => 'Version control, local server environments, analytics, and clear documentation.',
            'items' => [
                'Git & GitHub',
                'XAMPP',
                'Data Visualization',
                'Structured Technical Documentation',
            ],
        ],
    ],
    'projects' => [
        [
            'featured' => true,
            'category' => 'Desktop & Cloud Application',
            'title' => 'PharmaKeep',
            'subtitle' => 'Offline-First Pharmacy Inventory & Point-of-Sale System',
            'description' => 'Built an offline-first pharmacy inventory and POS application engineered for uninterrupted daily operations, featuring batch-level stock tracking, regulatory compliance rules, encrypted local data storage, and cloud synchronization.',
            'highlights' => [
                'Offline-first architecture with local persistence and cloud sync',
                'Batch tracking, expiry/stock controls, and POS checkout logic',
                'Embedded compliance workflows tailored to pharmacy operations',
            ],
            'stack' => ['Tauri', 'Rust', 'TypeScript', 'React', 'SQLite / SQLCipher', 'Supabase'],
        ],
        [
            'featured' => false,
            'category' => 'Web & Internal Systems',
            'title' => 'Organizational Web Properties & Internal Data-Tracking Tools',
            'subtitle' => 'Custom Web Platforms & Operational Dashboards',
            'description' => 'Developed organizational web properties and internal data-tracking tools that streamline reporting, centralize operational records, and present key metrics through clear, data-driven dashboards.',
            'highlights' => [
                'Clean, responsive organizational websites and web portals',
                'Structured internal tracking tools replacing manual spreadsheets',
                'Data visualization dashboards for decision-making and oversight',
            ],
            'stack' => ['PHP', 'JavaScript', 'Tailwind CSS', 'REST APIs', 'Data Visualization'],
        ],
    ],
    'experience' => [
        [
            'role' => 'Full-Stack Software Engineering',
            'focus' => 'Web & Desktop Applications',
            'description' => 'End-to-end delivery across frontend UI, backend APIs, relational data modeling, and cross-platform desktop packaging—prioritizing maintainability and real-world reliability.',
        ],
        [
            'role' => 'Project Coordination & Monitoring & Evaluation (M&E)',
            'focus' => 'Systems Thinking & Technical Documentation',
            'description' => 'Bridging program delivery and engineering by defining clear indicators, structured technical documentation, and audit-ready workflows that align software with organizational goals.',
        ],
    ],
    'delivery_process' => [
        [
            'step' => '01',
            'title' => 'Systems Discovery & Spec',
            'description' => 'Map real operational bottlenecks, compliance rules, and offline/online constraints into a clear technical blueprint.',
        ],
        [
            'step' => '02',
            'title' => 'Full-Stack & Native Build',
            'description' => 'Engineer responsive interfaces, hardened APIs, and encrypted local or cloud persistence with rapid milestone demos.',
        ],
        [
            'step' => '03',
            'title' => 'Hardening & Handover',
            'description' => 'Deliver deployment-ready software backed by structured documentation, audit trails, and clean maintainability.',
        ],
    ],
    'contact' => [
        'headline' => "Let's engineer your next reliable system.",
        'intro' => 'Available for full-stack web platforms, native desktop applications, POS/inventory systems, and data-driven internal tools. Select a scope or send a direct brief below.',
        'topics' => [
            'Full-Stack Web Platform',
            'Offline-First Desktop App',
            'POS & Inventory System',
            'Data Dashboard / M&E Tool',
        ],
        // Replace these placeholder values with your live contact details
        'email' => 'hello@jestmorekhapwondi.dev',
        'links' => [
            [
                'label' => 'GitHub',
                'value' => 'github.com/your-username',
                'url' => 'https://github.com/',
                'is_placeholder' => true,
            ],
            [
                'label' => 'LinkedIn',
                'value' => 'linkedin.com/in/your-profile',
                'url' => 'https://www.linkedin.com/',
                'is_placeholder' => true,
            ],
        ],
    ],
];
