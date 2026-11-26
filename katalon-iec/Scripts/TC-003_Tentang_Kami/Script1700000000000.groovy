import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/')
WebUI.click(findTestObject('Object Repository/Page_Navbar_Publik/menu_Tentang_Kami'))
WebUI.waitForPageLoad(10)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Tentang_Kami/img_Hero_Tentang_Kami'))
WebUI.scrollToElement(findTestObject('Object Repository/Page_Tentang_Kami/heading_Profil_IEC'), 5)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Tentang_Kami/heading_Profil_IEC'))
WebUI.scrollToElement(findTestObject('Object Repository/Page_Tentang_Kami/heading_Visi_dan_Misi'), 5)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Tentang_Kami/heading_Visi_dan_Misi'))
WebUI.scrollToElement(findTestObject('Object Repository/Page_Tentang_Kami/heading_Program_Pembelajaran'), 5)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Tentang_Kami/heading_Program_Pembelajaran'))
WebUI.closeBrowser()
