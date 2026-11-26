import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/topbar_Info_IEC'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/menu_Beranda'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/menu_Informasi_Kelas'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/menu_Jadwal_Belajar'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/menu_Tentang_Kami'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/btn_Daftar_Sekarang'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/btn_Login_Portal'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/footer_IEC'))

WebUI.click(findTestObject('Object Repository/Page_Navbar_Publik/menu_Informasi_Kelas'))
WebUI.waitForPageLoad(10)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/topbar_Info_IEC'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/footer_IEC'))

WebUI.click(findTestObject('Object Repository/Page_Navbar_Publik/menu_Tentang_Kami'))
WebUI.waitForPageLoad(10)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/topbar_Info_IEC'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/footer_IEC'))

WebUI.setViewPortSize(375, 812)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Navbar_Publik/btn_Hamburger_Mobile'))
WebUI.click(findTestObject('Object Repository/Page_Navbar_Publik/btn_Hamburger_Mobile'))
WebUI.closeBrowser()
