---
title: "I dictated the bug fix from a chairlift."
description: "spitzingsee.info answers one question: is it worth going today? Two months of research, four days of building – and a site I maintain by voice, from a chairlift if need be."
date: 2026-12-10
lang: en
slug: "spitzingsee-info"
tags: [ki, web]
cover: ../../../assets/insights/spitzingsee-info/spitzingsee-hero.webp
coverAlt: "Homepage of spitzingsee.info: “Fresh snow: 11 cm. Go early.” over a mountain panorama"
draft: false
---

On the second ski day of the season I was standing at the top of the Stümpfling, gloves off, phone in hand, testing my own website. It worked. Except for one thing.

The site is called spitzingsee.info. It answers one question: is it worth going today?

## What the site does

If you want to ski, sled or hike at Spitzingsee, an hour south of Munich, you need six tabs: lift status from the lift company, snow depth from the Bavarian environment agency, avalanche report, weather, webcams, bus timetable. And you still don't know whether the car park is full.

spitzingsee.info pulls all of that together. At the top, one sentence tells you what matters – tonight, for example: "Fresh snow: 11 cm. Go early." Below that, traffic lights for skiing, sledding, winter hiking and ski touring. Which lifts are running. How much snow is at the lake, and how much would be normal for this date, based on twenty winters. The avalanche level. The next bus. A map with every lift, piste, hut, toilet, bus stop and defibrillator.

![Map on spitzingsee.info with lifts, pistes, huts, bus stops and car parks](../../../assets/insights/spitzingsee-info/spitzingsee-karte.webp)
*Screenshot: spitzingsee.info*

The data comes from open sources and from the lift company. The site is built with Astro, like my other ones. No WordPress, no plugins, no page builder.

## The data nobody has

The most interesting question was what's missing. Whether a lift is running, the lift company reports. How full the car park is right now, whether the hut still has a free table, whether the piste is already chopped up – no API knows that. Only the person standing there knows.

So the guests report it themselves. One tap on the phone, done. The report shows up on the site immediately and disappears after 45 to 90 minutes, because by then it's stale. You can only report on site: the page checks your location to make sure you're really at the car park, in the hut or on the piste. The location is not stored.

![“Gerade am Spitzing” section: live reports from guests on road, car parks, pistes and huts](../../../assets/insights/spitzingsee-info/spitzingsee-live.webp)
*Screenshot: spitzingsee.info*

## And then the second ski day

The rule was: you can only rate a hut if you're within 20 metres of it. At my desk, that sounded sensible.

On the mountain, it didn't. GPS between a hut wall, trees and a slope is not accurate to 20 metres. I was standing in front of the hut, and the site told me I wasn't there.

So I sat down on the lift, took out my phone and dictated: extend the radius to 100 metres. By the time I got to the top, the fix was built. I tested it on the next run. It worked.

That's how I maintain the site. Not at a desk, not with a ticket to an agency, not through a backend. I say what's wrong, and Claude rebuilds it. This article too, by the way: dictated, with my content, in my voice. What's happening right now is pretty wild.

## Two months or four days?

Both.

It took two months until the site was live. Most of that wasn't code. It was research: what data exists, where, under which licence, how often it updates? What does someone need at seven in the morning at a kitchen table in Munich, deciding whether to drive out? What does someone need at eleven, standing at the car park? What do you leave out?

The actual build took about four days. Claude did the programming. I made the decisions.

That's the real shift. The work moves from building to thinking. The thinking you can't hand off. The building, these days, you can.

## Take a look

If you're at Spitzingsee: report how full your car park is. Tomorrow it'll help you.

And if you want something similar for your company, your association or your region – a site that pulls data from several sources, fills the gaps with its own users, and that you can maintain yourself, from a chairlift if need be: write to me.

[dieneue.social/en/contact](https://dieneue.social/en/contact)

*Chris Helmbrecht runs Die Neue, a marketing and AI consultancy in Munich. He has been building digital products since 1995 – and snowboards at Spitzingsee in winter.*
