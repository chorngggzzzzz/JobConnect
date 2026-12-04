import { Link } from "react-router";
import { Briefcase } from "lucide-react";

const footerGroups = [
  {
    title: "For Job Seekers",
    links: [
      { label: "Find Jobs", to: "/jobs" },
      { label: "Companies", to: "/companies" },
      { label: "Create Account", to: "/register" },
    ],
  },
  {
    title: "For Employers",
    links: [
      { label: "Post a Job", to: "/register" },
      { label: "Employer Log in", to: "/login" },
    ],
  },
  {
    title: "Legal",
    links: [
      { label: "Terms", to: "/terms" },
      { label: "Privacy", to: "/privacy" },
    ],
  },
];

export default function Footer() {
  return (
    <footer className="bg-blue-900 text-blue-100">
      <div className="mx-auto max-w-[1200px] px-4 py-12 sm:px-6 lg:px-8">
        <div className="grid gap-10 md:grid-cols-4">
          <div>
            <Link
              to="/"
              className="flex items-center gap-2 text-lg font-bold text-white"
            >
              <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-blue-700">
                <Briefcase size={20} aria-hidden="true" />
              </span>
              JobConnect
            </Link>
            <p className="mt-4 max-w-xs text-sm leading-6">
              Connecting talented people with the companies that need them.
            </p>
          </div>

          {footerGroups.map((group) => (
            <nav key={group.title} aria-label={group.title}>
              <h2 className="text-sm font-semibold text-white">
                {group.title}
              </h2>
              <ul className="mt-4 space-y-3">
                {group.links.map((link) => (
                  <li key={link.label}>
                    <Link
                      to={link.to}
                      className="text-sm hover:text-white hover:underline"
                    >
                      {link.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </nav>
          ))}
        </div>

        <p className="mt-10 border-t border-blue-800 pt-6 text-sm">
          &copy; {new Date().getFullYear()} JobConnect. All rights reserved.
        </p>
      </div>
    </footer>
  );
}
