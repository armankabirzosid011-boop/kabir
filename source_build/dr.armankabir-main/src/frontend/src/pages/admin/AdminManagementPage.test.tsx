// @vitest-environment jsdom

import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import AdminManagementPage from "./AdminManagementPage";

const mocks=vi.hoisted(()=>({adminManagementService:{
 list:vi.fn(),roles:vi.fn(),create:vi.fn(),status:vi.fn(),revokeSessions:vi.fn()
}}));

vi.mock("@/services/adminManagement",()=>({adminManagementService:mocks.adminManagementService}));

beforeEach(()=>{
 mocks.adminManagementService.list.mockResolvedValue({items:[{id:1,username:"content-admin",display_name:"Content Admin",is_active:true,last_login_at:"2026-12-04 10:00:00"}],pagination:{total:1}});
 mocks.adminManagementService.roles.mockResolvedValue({roles:[{id:1,name:"Content Admin",slug:"content_admin",is_system:true}],permissions:[]});
});
afterEach(cleanup);

describe("AdminManagementPage",()=>{
 it("shows administrator accounts and creation controls",async()=>{
  render(<AdminManagementPage />);
  expect(await screen.findByText("Content Admin")).toBeTruthy();
  expect(screen.getByRole("button",{name:"Create Administrator"})).toBeTruthy();
  expect(screen.getByRole("button",{name:"Revoke Sessions"})).toBeTruthy();
 });
});
