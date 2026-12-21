// Portfolio JavaScript
class Portfolio {
  constructor() {
    this.currentLanguage = "tr";
    this.theme = localStorage.getItem("theme") || "light";
    this.init();
  }

  init() {
    this.initializeTheme();
    this.bindEvents();
    this.loadProjects();
    this.loadBlogPosts();
    this.initializeAnimations();
    this.initializeScrollEffects();
  }

  // Theme Management
  initializeTheme() {
    if (this.theme === "dark") {
      document.documentElement.classList.add("dark");
    } else {
      document.documentElement.classList.remove("dark");
    }
  }

  toggleTheme() {
    this.theme = this.theme === "light" ? "dark" : "light";
    localStorage.setItem("theme", this.theme);

    if (this.theme === "dark") {
      document.documentElement.classList.add("dark");
    } else {
      document.documentElement.classList.remove("dark");
    }
  }

  // Language Management
  toggleLanguage() {
    this.currentLanguage = this.currentLanguage === "tr" ? "en" : "tr";
    this.updateLanguage();
    this.loadProjects();
    this.loadBlogPosts();

    // Update language button text and flag
    const langText = document.getElementById("langText");
    const langFlag = document.getElementById("langFlag");

    if (this.currentLanguage === "tr") {
      langText.textContent = "TR";
      langFlag.src = "https://flagcdn.com/w20/tr.png";
      langFlag.alt = "turkey-flag";
    } else {
      langText.textContent = "EN";
      langFlag.src = "https://flagcdn.com/w20/gb.png";
      langFlag.alt = "uk-flag";
    }
  }

  updateLanguage() {
    const elements = document.querySelectorAll("[data-tr][data-en]");
    elements.forEach((element) => {
      const text = element.getAttribute(`data-${this.currentLanguage}`);
      if (text) {
        element.textContent = text;
      }
    });

    // Update navigation from portfolioData if available
    if (typeof portfolioData !== "undefined") {
      const navData = portfolioData.navigation[this.currentLanguage];
      const navLinks = document.querySelectorAll(".nav-link");
      const navKeys = ["home", "about", "projects", "blog", "contact"];

      navLinks.forEach((link, index) => {
        if (navKeys[index] && navData[navKeys[index]]) {
          link.textContent = navData[navKeys[index]];
        }
      });
    }
  }

  // Event Binding
  bindEvents() {
    // Theme toggle
    document.getElementById("themeToggle").addEventListener("click", () => {
      this.toggleTheme();
    });

    // Language toggle
    document.getElementById("langToggle").addEventListener("click", () => {
      this.toggleLanguage();
    });

    // Mobile menu toggle
    document
      .getElementById("mobileMenuToggle")
      .addEventListener("click", () => {
        const mobileMenu = document.getElementById("mobileMenu");
        mobileMenu.classList.toggle("hidden");
      });

    // Hero button click
    document.getElementById("heroButton").addEventListener("click", () => {
      document
        .getElementById("projects")
        .scrollIntoView({ behavior: "smooth" });
    });

    // Scroll to top button
    document.getElementById("scrollToTop").addEventListener("click", () => {
      window.scrollTo({ top: 0, behavior: "smooth" });
    });

    // Smooth scroll for navigation links
    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
      anchor.addEventListener("click", (e) => {
        e.preventDefault();
        const target = document.querySelector(anchor.getAttribute("href"));
        if (target) {
          target.scrollIntoView({ behavior: "smooth" });
          // Close mobile menu if open
          document.getElementById("mobileMenu").classList.add("hidden");
        }
      });
    });

    // Window scroll events
    window.addEventListener("scroll", () => {
      this.handleScroll();
    });

    // Handle window resize
    window.addEventListener("resize", () => {
      this.handleResize();
    });
  }

  // Scroll Effects
  handleScroll() {
    const scrollTop = window.pageYOffset;
    const navbar = document.getElementById("navbar");
    const scrollToTopBtn = document.getElementById("scrollToTop");

    // Navbar background on scroll
    if (scrollTop > 100) {
      navbar.classList.add("navbar-scrolled");
    } else {
      navbar.classList.remove("navbar-scrolled");
    }

    // Show/hide scroll to top button
    if (scrollTop > 400) {
      scrollToTopBtn.classList.remove("opacity-0", "invisible");
      scrollToTopBtn.classList.add("opacity-100", "visible");
    } else {
      scrollToTopBtn.classList.add("opacity-0", "invisible");
      scrollToTopBtn.classList.remove("opacity-100", "visible");
    }
  }

  handleResize() {
    // Close mobile menu on resize to desktop
    if (window.innerWidth >= 768) {
      document.getElementById("mobileMenu").classList.add("hidden");
    }
  }

  // Animation Initialization
  initializeAnimations() {
    // Intersection Observer for fade-in animations
    const observerOptions = {
      threshold: 0.1,
      rootMargin: "0px 0px -50px 0px",
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
        }
      });
    }, observerOptions);

    // Observe all sections for animations
    document.querySelectorAll("section").forEach((section) => {
      section.classList.add("fade-in-section");
      observer.observe(section);
    });
  }

  initializeScrollEffects() {
    // Parallax effect for hero section (optional, subtle)
    window.addEventListener("scroll", () => {
      const scrolled = window.pageYOffset;
      const heroSection = document.getElementById("home");
      if (heroSection && scrolled < window.innerHeight) {
        heroSection.style.transform = `translateY(${scrolled * 0.1}px)`;
      }
    });
  }

  // Data Loading
  loadProjects() {
    const projects = this.getProjectsData();
    const projectsGrid = document.getElementById("projectsGrid");

    projectsGrid.innerHTML = projects
      .map(
        (project) => `
            <div class="project-card">
                <div class="relative overflow-hidden">
                    <img src="${project.image}" alt="${
          project.title
        }" class="w-full h-48 object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent opacity-0 hover:opacity-100 transition-opacity duration-300"></div>
                </div>
                <div class="p-6">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">${
                      project.title
                    }</h3>
                    <p class="text-gray-600 dark:text-gray-300 mb-4 leading-relaxed">${
                      project.description
                    }</p>
                    <div class="flex flex-wrap gap-2 mb-4">
                        ${project.technologies
                          .map(
                            (tech) => `<span class="tech-badge">${tech}</span>`
                          )
                          .join("")}
                    </div>
                    <div class="flex space-x-3">
                        <a href="${
                          project.github
                        }" target="_blank" rel="noopener noreferrer" 
                           class="btn-secondary flex items-center text-sm">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
                            </svg>
                            GitHub
                        </a>
                        <a href="${
                          project.demo
                        }" target="_blank" rel="noopener noreferrer" 
                           class="bg-tech-blue-600 hover:bg-tech-blue-700 text-white px-4 py-2 rounded-full text-sm font-semibold transition-all duration-300 hover:scale-105 flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                            </svg>
                            Demo
                        </a>
                    </div>
                </div>
            </div>
        `
      )
      .join("");
  }

  loadBlogPosts() {
    const posts = this.getBlogPostsData();
    const blogPosts = document.getElementById("blogPosts");

    blogPosts.innerHTML = posts
      .map(
        (post) => `
            <article class="blog-card">
                <div class="flex items-center text-sm text-gray-500 dark:text-gray-400 mb-3">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span class="mr-4">${post.date}</span>
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>${post.readTime}</span>
                </div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3 hover:text-tech-blue-600 dark:hover:text-tech-blue-400 cursor-pointer transition-colors">
                    ${post.title}
                </h3>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">${post.excerpt}</p>
            </article>
        `
      )
      .join("");
  }

  // Data Sources
  getProjectsData() {
    const data = {
      tr: [
        {
          title: "E-Ticaret Platformu",
          description:
            "React ve Node.js kullanarak geliştirilen tam özellikli e-ticaret platformu. Ödeme sistemi, admin paneli ve gerçek zamanlı bildirimleri içerir.",
          technologies: ["React", "Node.js", "MongoDB", "Stripe", "Socket.io"],
          github: "https://github.com/gokhan/ecommerce-platform",
          demo: "https://demo-ecommerce.com",
          image:
            "https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=500&h=300&fit=crop",
        },
        {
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
        },
        {
          title: "Hava Durumu Uygulaması",
          description:
            "Konum bazlı hava durumu bilgileri sunan PWA uygulaması. Offline çalışma desteği ve push bildirimleri.",
          technologies: ["React", "PWA", "Weather API", "Service Workers"],
          github: "https://github.com/gokhan/weather-app",
          demo: "https://weather-app-demo.com",
          image:
            "https://images.unsplash.com/photo-1504608524841-42fe6f032b4b?w=500&h=300&fit=crop",
        },
        {
          title: "Blog Platformu",
          description:
            "Markdown destekli blog yazma platformu. SEO optimizasyonu, yorum sistemi ve kategori yönetimi.",
          technologies: ["Next.js", "MDX", "MongoDB", "NextAuth"],
          github: "https://github.com/gokhan/blog-platform",
          demo: "https://blog-platform-demo.com",
          image:
            "https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?w=500&h=300&fit=crop",
        },
      ],
      en: [
        {
          title: "E-Commerce Platform",
          description:
            "Full-featured e-commerce platform built with React and Node.js. Includes payment system, admin panel, and real-time notifications.",
          technologies: ["React", "Node.js", "MongoDB", "Stripe", "Socket.io"],
          github: "https://github.com/gokhan/ecommerce-platform",
          demo: "https://demo-ecommerce.com",
          image:
            "https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=500&h=300&fit=crop",
        },
        {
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
        },
        {
          title: "Weather Application",
          description:
            "Location-based weather information PWA application. Supports offline functionality and push notifications.",
          technologies: ["React", "PWA", "Weather API", "Service Workers"],
          github: "https://github.com/gokhan/weather-app",
          demo: "https://weather-app-demo.com",
          image:
            "https://images.unsplash.com/photo-1504608524841-42fe6f032b4b?w=500&h=300&fit=crop",
        },
        {
          title: "Blog Platform",
          description:
            "Markdown-supported blog writing platform. SEO optimization, commenting system, and category management.",
          technologies: ["Next.js", "MDX", "MongoDB", "NextAuth"],
          github: "https://github.com/gokhan/blog-platform",
          demo: "https://blog-platform-demo.com",
          image:
            "https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?w=500&h=300&fit=crop",
        },
      ],
    };

    return data[this.currentLanguage];
  }

  getBlogPostsData() {
    const data = {
      tr: [
        {
          title: "React 18'in Yeni Özellikleri",
          excerpt:
            "React 18 ile gelen Concurrent Features, Suspense ve diğer yenilikler hakkında detaylı inceleme.",
          date: "15 Ocak 2024",
          readTime: "5 dk okuma",
        },
        {
          title: "Modern CSS Teknikleri",
          excerpt:
            "Grid, Flexbox ve CSS custom properties ile modern web tasarımı yaklaşımları.",
          date: "10 Ocak 2024",
          readTime: "7 dk okuma",
        },
        {
          title: "Node.js Performance Optimizasyonu",
          excerpt:
            "Node.js uygulamalarında performans artırıcı teknikler ve best practices.",
          date: "5 Ocak 2024",
          readTime: "8 dk okuma",
        },
      ],
      en: [
        {
          title: "New Features in React 18",
          excerpt:
            "Detailed review of Concurrent Features, Suspense and other innovations coming with React 18.",
          date: "January 15, 2024",
          readTime: "5 min read",
        },
        {
          title: "Modern CSS Techniques",
          excerpt:
            "Modern web design approaches with Grid, Flexbox and CSS custom properties.",
          date: "January 10, 2024",
          readTime: "7 min read",
        },
        {
          title: "Node.js Performance Optimization",
          excerpt:
            "Performance enhancement techniques and best practices in Node.js applications.",
          date: "January 5, 2024",
          readTime: "8 min read",
        },
      ],
    };

    return data[this.currentLanguage];
  }
}

// Initialize Portfolio when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  new Portfolio();
});

// Service Worker Registration (optional for PWA features)
if ("serviceWorker" in navigator) {
  window.addEventListener("load", () => {
    navigator.serviceWorker
      .register("/sw.js")
      .then((registration) => {
        console.log("SW registered: ", registration);
      })
      .catch((registrationError) => {
        console.log("SW registration failed: ", registrationError);
      });
  });
}
