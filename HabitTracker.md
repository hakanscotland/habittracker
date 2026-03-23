# Habit Streak Tracker -- Ön Analiz Dokümanı

## Proje Türü

HTML5 Web Application

## Amaç

Kullanıcıların günlük alışkanlıklarını takip edebileceği, streak
sayısını görebileceği ve hedef belirleyebileceği bir web uygulaması
geliştirmek.

------------------------------------------------------------------------

# Proje Tanımı

Habit Streak Tracker, kullanıcıların günlük alışkanlıklarını takip
edebileceği, streak (üst üste yapma) sayısını görebileceği ve hedef
belirleyebileceği bir web uygulamasıdır.

Örnek alışkanlıklar:

-   Gym
-   Study
-   Drink Water
-   Read Book
-   Meditation

Amaç:

-   Kullanıcının motivasyonunu artırmak
-   Günlük alışkanlıklarını düzenli hale getirmek
-   Self-improvement trendine uygun bir araç sunmak

------------------------------------------------------------------------

# Hedef Kullanıcılar

-   Öğrenciler\
-   Spor yapan kişiler\
-   Self-improvement meraklıları\
-   Günlük rutin oluşturmak isteyen kişiler\
-   Freelancers / Remote çalışanlar

------------------------------------------------------------------------

# Core Features

## Habit Management

Kullanıcı:

-   Yeni alışkanlık ekleyebilir
-   Alışkanlık silebilir
-   Alışkanlık düzenleyebilir

Alanlar:

-   Habit Name
-   Icon (emoji seçilebilir)
-   Target (örn: 30 gün)

------------------------------------------------------------------------

## Streak Counter

Her alışkanlık için:

-   Günlük işaretleme yapılır
-   Arka arkaya yapılan günler sayılır
-   Streak bozulursa sıfırlanır

Gösterilecek:

-   Current Streak
-   Longest Streak

------------------------------------------------------------------------

## Daily Check System

Kullanıcı:

-   Günlük checkbox işaretler
-   Her gün sadece 1 kez işaretleyebilir

UI seçenekleri:

-   Takvim görünümü veya\
-   Günlük liste görünümü

------------------------------------------------------------------------

## Target System

Kullanıcı hedef belirleyebilir:

Örnek:

-   7 days streak
-   30 days streak
-   100 days challenge

Tamamlanınca:

-   Badge kazanılır
-   Kutlama animasyonu olabilir

------------------------------------------------------------------------

# Data Storage Strategy

Başlangıç:

LocalStorage kullanılacak.

Örnek veri:

``` json
{
  "habits": [
    {
      "id": 1,
      "name": "Gym",
      "streak": 5,
      "longest": 12,
      "target": 30,
      "dates": [
        "2026-03-01",
        "2026-03-02"
      ]
    }
  ]
}
```

------------------------------------------------------------------------

# Technical Stack

Frontend:

-   HTML5
-   CSS3
-   JavaScript (Vanilla JS)

Opsiyonel:

-   TailwindCSS
-   Chart.js
-   IndexedDB

------------------------------------------------------------------------

# Functional Requirements

-   User can add habit\
-   User can delete habit\
-   User can mark habit done\
-   System calculates streak\
-   System saves data\
-   Target tracking works

------------------------------------------------------------------------

# Non-Functional Requirements

-   Page loads under 2 seconds\
-   Works on Chrome, Edge, Firefox\
-   Mobile responsive\
-   Uses LocalStorage\
-   No external API initially

------------------------------------------------------------------------

# Development Roadmap

## Phase 1 --- MVP

-   Basic UI\
-   Add Habit\
-   Daily Check\
-   Streak Count\
-   LocalStorage Save

## Phase 2

-   Calendar UI\
-   Progress Bar\
-   Target System

## Phase 3

-   Animations\
-   Achievements\
-   Data Visualization

------------------------------------------------------------------------

# MVP Scope

Included:

-   Add Habit\
-   Mark Today\
-   Streak Counter\
-   LocalStorage Save

Excluded:

-   Cloud Sync\
-   Login\
-   Notifications

------------------------------------------------------------------------

# Next Step

Wireframe çizimi ve index.html başlangıç skeleton oluşturulması.
