// @vitest-environment jsdom

import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import HeroPresentation from "./HeroPresentation";

afterEach(cleanup);

describe("HeroPresentation", () => {
  it("renders English and Bangla Hero content in preview mode", () => {
    render(<HeroPresentation preview hero={{
      taglineEn: "Dr. Arman Kabir Care",
      taglineBn: "ডা. আরমান কবির কেয়ার",
      subheadingEn: "Consultation and patient care",
      subheadingBn: "চিকিৎসা পরামর্শ",
      cta1Label: "Book Appointment",
      cta1LabelBn: "অ্যাপয়েন্টমেন্ট নিন",
      cta2Label: "Emergency",
      cta2LabelBn: "জরুরি",
      published: true,
      trustBadgesVisible: false,
    }} language="en" />);
    expect(screen.getByText("Dr. Arman Kabir Care")).toBeTruthy();
    expect(screen.getByText("Consultation and patient care")).toBeTruthy();
  });

  it("renders Bangla preview content", () => {
    render(<HeroPresentation preview hero={{
      taglineEn: "Dr. Arman Kabir Care",
      taglineBn: "ডা. আরমান কবির কেয়ার",
      subheadingEn: "Consultation",
      subheadingBn: "চিকিৎসা",
      cta1Label: "Book",
      cta1LabelBn: "অ্যাপয়েন্টমেন্ট",
      cta2Label: "Emergency",
      cta2LabelBn: "জরুরি",
    }} language="bn" />);
    expect(screen.getByText("ডা. আরমান কবির কেয়ার")).toBeTruthy();
  });
});
