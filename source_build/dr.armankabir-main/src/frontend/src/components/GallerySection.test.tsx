// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, within } from "@testing-library/react";
import type { ReactNode } from "react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import GallerySection from "./GallerySection";

const mocks = vi.hoisted(() => ({
  useSiteConfig: vi.fn(),
  clinicGalleryService: {
    listPublic: vi.fn(),
    listAdmin: vi.fn(),
    categories: vi.fn(),
    statistics: vi.fn(),
  },
}));

vi.mock("@/hooks/useSiteConfig", () => ({ useSiteConfig: mocks.useSiteConfig }));
vi.mock("@/services/clinicGallery", () => ({ clinicGalleryService: mocks.clinicGalleryService }));
vi.mock("motion/react", () => {
  const MotionWrapper = ({ children }: { children: ReactNode }) => <>{children}</>;
  return { motion: { header: MotionWrapper, article: MotionWrapper } };
});

const image = {
  id: 1,
  title: "Reception",
  caption: "Clinic reception",
  caption_bn: "",
  alt_text: "Clinic reception area",
  category_id: 1,
  category: "Reception",
  image_url: "/uploads/clinic-gallery/reception.jpg",
  thumbnail_url: "/uploads/clinic-gallery/reception-thumb.webp",
  width: 1200,
  height: 900,
  is_featured: false,
};

beforeEach(() => {
  mocks.useSiteConfig.mockReturnValue({
    config: { gallerySection: { heading: "Clinic Gallery", headingBn: "" } },
    updateGallery: vi.fn(),
  });
  mocks.clinicGalleryService.listPublic.mockResolvedValue({
    images: [image],
    categories: [{ id: 1, name: "Reception" }],
    pagination: { page: 1, limit: 24, total: 1, has_more: false },
  });
  mocks.clinicGalleryService.listAdmin.mockResolvedValue({
    images: [{ ...image, is_published: false, sort_order: 10 }],
    pagination: { page: 1, limit: 24, total: 1, has_more: false },
  });
  mocks.clinicGalleryService.categories.mockResolvedValue([
    { id: 1, name: "Reception", is_active: true, image_count: 1 },
  ]);
  mocks.clinicGalleryService.statistics.mockResolvedValue({
    statistics: {
      total_images: 1,
      published_images: 0,
      draft_images: 1,
      featured_images: 0,
      storage_bytes: 1024,
    },
    recent: [],
    limits: { file_size_bytes: 10485760, max_dimension: 10000, max_pixels: 20000000 },
  });
});

afterEach(cleanup);

describe("clinic gallery", () => {
  it("shows public photos and opens the photo viewer without admin controls", async () => {
    render(<GallerySection isAdmin={false} />);

    const photoButton = await screen.findByRole("button", { name: "View Reception" });
    expect(screen.queryByLabelText("Uploaded from")).toBeNull();
    expect(screen.queryByRole("button", { name: "Choose images" })).toBeNull();

    fireEvent.click(photoButton);
    const dialog = await screen.findByRole("dialog");
    expect(within(dialog).getByRole("heading", { name: "Reception" })).toBeTruthy();
    expect(within(dialog).getByAltText("Clinic reception area")).toBeTruthy();
  });

  it("shows upload and date-filter controls only to gallery administrators", async () => {
    render(<GallerySection isAdmin />);

    expect(await screen.findByLabelText("Uploaded from")).toBeTruthy();
    expect(screen.getByLabelText("Uploaded through")).toBeTruthy();
    expect(screen.getByRole("button", { name: "Choose images" })).toBeTruthy();
    expect(screen.getByRole("button", { name: "Migrate legacy photos" })).toBeTruthy();
  });
});
