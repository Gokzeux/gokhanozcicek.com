// Portfolio Data - Mock content for easy customization
const portfolioData = {
  // Personal Information
  personal: {
    name: "Gökhan Özçiçek",
    title: {
      tr: "Full-Stack Developer",
      en: "Full-Stack Developer",
    },
    description: {
      tr: "Modern web teknolojileri ile kullanıcı odaklı çözümler geliştiren tutkulu bir yazılım geliştiricisiyim.",
      en: "A passionate software developer creating user-focused solutions with modern web technologies.",
    },
    email: "gokhan@example.com", // Kullanıcı tarafından doldurulacak
    github: "https://github.com/gokhan", // Kullanıcı tarafından doldurulacak
    linkedin: "https://linkedin.com/in/gokhan-ozcicek", // Kullanıcı tarafından doldurulacak
  },

  // About Section
  about: {
    description: {
      tr: "3+ yıl deneyime sahip Full-Stack Developer olarak frontend ve backend teknolojilerinde uzmanlaşmış durumdayım. Kullanıcı deneyimini ön planda tutarak, performanslı ve ölçeklenebilir web uygulamaları geliştiriyorum.",
      en: "As a Full-Stack Developer with 3+ years of experience, I specialize in frontend and backend technologies. I develop performant and scalable web applications with user experience as a priority.",
    },
    skills: [
      "React & Next.js",
      "Node.js & Express",
      "MongoDB & PostgreSQL",
      "TypeScript",
      "TailwindCSS",
      "Docker",
      "AWS",
      "Git & GitHub",
      "Python",
      "PHP",
      "Vue.js",
      "Laravel",
    ],
  },

  // Projects Data
  projects: {
    tr: [
      {
        id: 1,
        title: "E-Ticaret Platformu",
        description:
          "React ve Node.js kullanarak geliştirilen tam özellikli e-ticaret platformu. Ödeme sistemi, admin paneli ve gerçek zamanlı bildirimleri içerir.",
        technologies: ["React", "Node.js", "MongoDB", "Stripe", "Socket.io"],
        github: "https://github.com/gokhan/ecommerce-platform",
        demo: "https://demo-ecommerce.com",
        image:
          "https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=500&h=300&fit=crop",
        featured: true,
      },
      {
        id: 2,
        title: "Görev Yönetim Uygulaması",
        description:
          "Takım çalışması için geliştirilmiş kanban tarzı görev yönetim sistemi. Drag & drop özelliği ve gerçek zamanlı senkronizasyon.",
        technologies: [
          "Next.js",
          "TypeScript",
          "Prisma",
          "PostgreSQL",
          "TailwindCSS",
        ],
        github: "https://github.com/gokhan/task-manager",
        demo: "https://task-manager-demo.com",
        image:
          "https://images.unsplash.com/photo-1611224923853-80b023f02d71?w=500&h=300&fit=crop",
        featured: true,
      },
      {
        id: 3,
        title: "Hava Durumu Uygulaması",
        description:
          "Konum bazlı hava durumu bilgileri sunan PWA uygulaması. Offline çalışma desteği ve push bildirimleri.",
        technologies: ["React", "PWA", "Weather API", "Service Workers"],
        github: "https://github.com/gokhan/weather-app",
        demo: "https://weather-app-demo.com",
        image:
          "https://images.unsplash.com/photo-1504608524841-42fe6f032b4b?w=500&h=300&fit=crop",
        featured: false,
      },
      {
        id: 4,
        title: "Blog Platformu",
        description:
          "Markdown destekli blog yazma platformu. SEO optimizasyonu, yorum sistemi ve kategori yönetimi.",
        technologies: ["Next.js", "MDX", "MongoDB", "NextAuth"],
        github: "https://github.com/gokhan/blog-platform",
        demo: "https://blog-platform-demo.com",
        image:
          "https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?w=500&h=300&fit=crop",
        featured: false,
      },
      {
        id: 5,
        title: "Sosyal Medya Dashboard",
        description:
          "Çoklu sosyal medya hesaplarını yönetmek için geliştirilmiş analytics dashboard'u. Detaylı raporlama ve otomatik paylaşım özellikleri.",
        technologies: ["Vue.js", "Laravel", "MySQL", "Chart.js"],
        github: "https://github.com/gokhan/social-dashboard",
        demo: "https://social-dashboard-demo.com",
        image:
          "https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=500&h=300&fit=crop",
        featured: false,
      },
      {
        id: 6,
        title: "Kripto Para Takip Uygulaması",
        description:
          "Gerçek zamanlı kripto para fiyatlarını takip eden mobil uygulaması. Portfolio yönetimi ve alarm sistemi.",
        technologies: ["React Native", "Firebase", "CoinGecko API"],
        github: "https://github.com/gokhan/crypto-tracker",
        demo: "https://crypto-tracker-demo.com",
        image:
          "https://images.unsplash.com/photo-1518546305927-5a555bb7020d?w=500&h=300&fit=crop",
        featured: false,
      },
    ],
    en: [
      {
        id: 1,
        title: "E-Commerce Platform",
        description:
          "Full-featured e-commerce platform built with React and Node.js. Includes payment system, admin panel, and real-time notifications.",
        technologies: ["React", "Node.js", "MongoDB", "Stripe", "Socket.io"],
        github: "https://github.com/gokhan/ecommerce-platform",
        demo: "https://demo-ecommerce.com",
        image:
          "https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=500&h=300&fit=crop",
        featured: true,
      },
      {
        id: 2,
        title: "Task Management App",
        description:
          "Kanban-style task management system developed for team collaboration. Features drag & drop and real-time synchronization.",
        technologies: [
          "Next.js",
          "TypeScript",
          "Prisma",
          "PostgreSQL",
          "TailwindCSS",
        ],
        github: "https://github.com/gokhan/task-manager",
        demo: "https://task-manager-demo.com",
        image:
          "https://images.unsplash.com/photo-1611224923853-80b023f02d71?w=500&h=300&fit=crop",
        featured: true,
      },
      {
        id: 3,
        title: "Weather Application",
        description:
          "Location-based weather information PWA application. Supports offline functionality and push notifications.",
        technologies: ["React", "PWA", "Weather APIs", "Service Workers"],
        github: "https://github.com/gokhan/weather-app",
        demo: "https://weather-app-demo.com",
        image:
          "https://images.unsplash.com/photo-1504608524841-42fe6f032b4b?w=500&h=300&fit=crop",
        featured: false,
      },
      {
        id: 4,
        title: "Blog Platform",
        description:
          "Markdown-supported blog writing platform. SEO optimization, commenting system, and category management.",
        technologies: ["Next.js", "MDX", "MongoDB", "NextAuth"],
        github: "https://github.com/gokhan/blog-platform",
        demo: "https://blog-platform-demo.com",
        image:
          "https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?w=500&h=300&fit=crop",
        featured: false,
      },
      {
        id: 5,
        title: "Social Media Dashboard",
        description:
          "Analytics dashboard developed for managing multiple social media accounts. Detailed reporting and automated sharing features.",
        technologies: ["Vue.js", "Laravel", "MySQL", "Chart.js"],
        github: "https://github.com/gokhan/social-dashboard",
        demo: "https://social-dashboard-demo.com",
        image:
          "https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=500&h=300&fit=crop",
        featured: false,
      },
      {
        id: 6,
        title: "Crypto Tracker App",
        description:
          "Mobile application for tracking real-time cryptocurrency prices. Portfolio management and alert system.",
        technologies: ["React Native", "Firebase", "CoinGecko API"],
        github: "https://github.com/gokhan/crypto-tracker",
        demo: "https://crypto-tracker-demo.com",
        image:
          "https://images.unsplash.com/photo-1518546305927-5a555bb7020d?w=500&h=300&fit=crop",
        featured: false,
      },
    ],
  },

  // Blog Posts Data
  blog: {
    tr: [
      {
        id: 1,
        title: "React 18'in Yeni Özellikleris",
        excerpt:
          "React 18 ile gelen Concurrent Features, Suspense ve diğer yenilikler hakkında detaylı inceleme. Modern React uygulamaları geliştirirken dikkat edilmesi gereken önemli noktalar.",
        date: "15 Ocak 2024",
        readTime: "5 dk okuma",
        slug: "react-18-yeni-ozellikler",
        tags: ["React", "JavaScript", "Frontend"],
        featured: true,
      },
      {
        id: 2,
        title: "Modern CSS Teknikleri",
        excerpt:
          "Grid, Flexbox ve CSS custom properties ile modern web tasarımı yaklaşımları. Responsive tasarım ve performans optimizasyonu teknikleri.",
        date: "10 Ocak 2024",
        readTime: "7 dk okuma",
        slug: "modern-css-teknikleri",
        tags: ["CSS", "Web Design", "Frontend"],
        featured: false,
      },
      {
        id: 3,
        title: "Node.js Performance Optimizasyonu",
        excerpt:
          "Node.js uygulamalarında performans artırıcı teknikler ve best practices. Clustering, caching ve database optimizasyonu konuları.",
        date: "5 Ocak 2024",
        readTime: "8 dk okuma",
        slug: "nodejs-performance-optimizasyonu",
        tags: ["Node.js", "Backend", "Performance"],
        featured: false,
      },
      {
        id: 4,
        title: "TypeScript ile Güvenli Web Geliştirme",
        excerpt:
          "TypeScript kullanarak daha güvenli ve sürdürülebilir web uygulamaları geliştirme rehberi. Type safety ve kod kalitesi.",
        date: "28 Aralık 2023",
        readTime: "6 dk okuma",
        slug: "typescript-guvenli-web-geliştirme",
        tags: ["TypeScript", "JavaScript", "Code Quality"],
        featured: false,
      },
    ],
    en: [
      {
        id: 1,
        title: "New Features in React 18",
        excerpt:
          "Detailed review of Concurrent Features, Suspense and other innovations coming with React 18. Important points to consider when developing modern React applications.",
        date: "January 15, 2024",
        readTime: "5 min read",
        slug: "react-18-new-features",
        tags: ["React", "JavaScript", "Frontend"],
        featured: true,
      },
      {
        id: 2,
        title: "Modern CSS Techniques",
        excerpt:
          "Modern web design approaches with Grid, Flexbox and CSS custom properties. Responsive design and performance optimization techniques.",
        date: "January 10, 2024",
        readTime: "7 min read",
        slug: "modern-css-techniques",
        tags: ["CSS", "Web Design", "Frontend"],
        featured: false,
      },
      {
        id: 3,
        title: "Node.js Performance Optimization",
        excerpt:
          "Performance enhancement techniques and best practices in Node.js applications. Topics include clustering, caching and database optimization.",
        date: "January 5, 2024",
        readTime: "8 min read",
        slug: "nodejs-performance-optimization",
        tags: ["Node.js", "Backend", "Performance"],
        featured: false,
      },
      {
        id: 4,
        title: "Secure Web Development with TypeScript",
        excerpt:
          "Guide to developing safer and more maintainable web applications using TypeScript. Type safety and code quality.",
        date: "December 28, 2023",
        readTime: "6 min read",
        slug: "secure-web-development-typescript",
        tags: ["TypeScript", "JavaScript", "Code Quality"],
        featured: false,
      },
    ],
  },

  // Navigation Data
  navigation: {
    tr: {
      home: "Ana Sayfa",
      about: "Hakkımda",
      projects: "Projeler",
      blog: "Blog",
      contact: "İletişim",
    },
    en: {
      home: "Homepage",
      about: "About",
      projects: "Projects",
      blog: "Blog",
      contact: "Contact",
    },
  },

  // CTA Buttons
  cta: {
    tr: {
      viewProjects: "Projelerimi Gör",
      contactMe: "Benimle İletişime Geç",
      downloadCV: "CV İndir",
      viewDemo: "Demo",
      viewCode: "Kod",
      readMore: "Devamını Oku",
    },
    en: {
      viewProjects: "View My Projects",
      contactMe: "Get In Touch",
      downloadCV: "Download CV",
      viewDemo: "Demo",
      viewCode: "Code",
      readMore: "Read More",
    },
  },

  // Footer Data
  footer: {
    copyright: {
      tr: "© 2024 Gökhan Özçiçek. Tüm hakları saklıdır.",
      en: "© 2024 Gökhan Özçiçek. All rights reserved.",
    },
  },

  // Contact Messages
  contact: {
    title: {
      tr: "İletişim",
      en: "Contact",
    },
    description: {
      tr: "Benimle iletişime geçmek için aşağıdaki kanalları kullanabilirsiniz.",
      en: "You can use the following channels to get in touch with me.",
    },
  },
};

// Export for use in other scripts (if using modules)
if (typeof module !== "undefined" && module.exports) {
  module.exports = portfolioData;
}
