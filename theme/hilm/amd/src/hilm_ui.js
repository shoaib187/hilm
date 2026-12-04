// This file is part of Moodle - http://moodle.org/
//
// AMD UI module for theme_hilm: scroll-aware header, interactive journey steps & testimonial carousel.

define([], function() {
    'use strict';

    var TESTIMONIALS = [
        {
            quote: "The structured curriculum and dedicated teachers have transformed my children's learning experience.",
            name: "Aisha Rahman",
            role: "Parent of 2 Students",
            initials: "AR",
            stars: 5
        },
        {
            quote: "Hilm's approach to online Islamic education is revolutionary. The combination of traditional values with modern technology is exactly what we need.",
            name: "Dr. Omar Hassan",
            role: "Education Consultant",
            initials: "OH",
            stars: 5
        },
        {
            quote: "Managing my batch, conducting live Zoom classes, marking attendance, and tracking student progress has never been easier.",
            name: "Yusuf Al-Khatib",
            role: "Qur'an & Tafseer Teacher",
            initials: "YK",
            stars: 5
        },
        {
            quote: "The structured batch system, live sessions, and controlled recordings have given my studies discipline and clarity.",
            name: "Maryam Siddiqui",
            role: "Student, Batch Sep 2026",
            initials: "MS",
            stars: 5
        },
        {
            quote: "As a homeschooling parent, transparent attendance reports and direct teacher Q&A have given our family complete peace of mind.",
            name: "Zainab Khan",
            role: "Parent",
            initials: "ZK",
            stars: 5
        },
        {
            quote: "The recorded lectures and verifiable completion certificates make Hilm Institute stand apart from ordinary video platforms.",
            name: "Yusuf Ibrahim",
            role: "University Student",
            initials: "YI",
            stars: 5
        }
    ];

    return {
        init: function() {
            // 1. Scroll-aware floating header.
            var header = document.getElementById('hilmHeader');
            if (header) {
                var onScroll = function() {
                    header.classList.toggle('is-scrolled', window.scrollY > 36);
                };
                window.addEventListener('scroll', onScroll, {passive: true});
                onScroll();
            }

            // 2. Smooth anchor scrolling with header offset.
            document.addEventListener('click', function(e) {
                var anchor = e.target.closest('a[href^="#"]');
                if (!anchor) {
                    return;
                }
                var href = anchor.getAttribute('href');
                if (!href || href.length <= 1) {
                    return;
                }
                var target = document.querySelector(href);
                if (!target) {
                    return;
                }
                e.preventDefault();
                var top = target.getBoundingClientRect().top + window.pageYOffset - 80;
                window.scrollTo({top: top, behavior: 'smooth'});
            });

            // 3. Interactive Journey Wave step selection.
            var steps = document.querySelectorAll('#hilmWaveWrap .hilm-wave-step');
            if (steps.length) {
                steps.forEach(function(stepEl, idx) {
                    stepEl.addEventListener('click', function() {
                        steps.forEach(function(s, i) {
                            var circle = s.querySelector('.hilm-step-circle');
                            s.classList.toggle('is-active', i === idx);
                            s.classList.toggle('is-done', i < idx);
                            if (circle) {
                                circle.innerHTML = (i < idx) ? '<i class="fa fa-check"></i>' : ('0' + (i + 1));
                            }
                        });
                    });
                });
            }

            // 4. Community Testimonials Carousel.
            var qEl = document.getElementById('hilmTestimonialQuote');
            var nameEl = document.getElementById('hilmTestimonialName');
            var roleEl = document.getElementById('hilmTestimonialRole');
            var avEl = document.getElementById('hilmTestimonialAvatar');
            var dotsEl = document.getElementById('hilmTestimonialDots');

            if (qEl && dotsEl) {
                var current = 0;
                var renderSlide = function(index) {
                    current = index % TESTIMONIALS.length;
                    var item = TESTIMONIALS[current];
                    qEl.style.opacity = '0.2';
                    setTimeout(function() {
                        qEl.textContent = item.quote;
                        if (nameEl) { nameEl.textContent = item.name; }
                        if (roleEl) { roleEl.textContent = item.role; }
                        if (avEl) { avEl.textContent = item.initials; }
                        qEl.style.opacity = '1';
                    }, 160);

                    var btns = dotsEl.querySelectorAll('button');
                    btns.forEach(function(b, i) {
                        b.classList.toggle('active', i === current);
                    });
                };

                dotsEl.innerHTML = '';
                TESTIMONIALS.forEach(function(_, i) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('aria-label', 'Show testimonial ' + (i + 1));
                    if (i === 0) { btn.className = 'active'; }
                    btn.addEventListener('click', function() { renderSlide(i); });
                    dotsEl.appendChild(btn);
                });

                setInterval(function() {
                    renderSlide(current + 1);
                }, 6000);
            }
        }
    };
});
